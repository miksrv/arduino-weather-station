<?php

namespace App\Controllers;

use App\Entities\WeatherDataEntity;
use App\Models\RawWeatherDataModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use DateTime;
use Exception;

/**
 * Class Sensors
 *
 * Receives and persists sensor readings posted by the Arduino/ESP32 weather station.
 *
 * @package App\Controllers
 */
class Sensors extends ResourceController
{
    /** @var int First firmware payload version (`fw`) that sends wind in m/s and degrees */
    public const WIND_UNITS_PAYLOAD_VERSION = 2;

    protected $format = 'json';

    protected RawWeatherDataModel $weatherDataModel;
    protected WeatherDataEntity   $weatherDataEntity;

    /**
     * Initialises the raw weather data model and entity.
     */
    public function __construct()
    {
        $this->weatherDataModel  = new RawWeatherDataModel();
        $this->weatherDataEntity = new WeatherDataEntity();
    }

    /**
     * Validates the Arduino token, parses the POST payload, and persists the reading.
     *
     * Expected query parameter:
     *   - token (required): shared secret configured via app.arduino.token env variable
     *
     * Expected POST body fields:
     *   - t  (float): temperature
     *   - p  (float): pressure, mmHg from the station firmware (hPa is accepted too)
     *   - h  (float): humidity
     *   - ws (float): wind speed, m/s
     *   - wd (int):   wind direction in degrees
     *   - uv (float): UV index
     *   - fw (int):   payload version; wind is taken only from version {@see self::WIND_UNITS_PAYLOAD_VERSION} on
     *
     * Every field is checked on its own: a non-numeric or out-of-range value is dropped (and logged) instead of
     * rejecting the whole reading; negative wind speed / UV (calm anemometer, night) is clamped to 0.
     *
     * @return ResponseInterface
     * @throws Exception
     */
    public function setWeather(): ResponseInterface
    {
        $token       = $this->request->getGet('token');
        $secretToken = getenv('app.arduino.token');

        // Constant-time comparison; fail closed when the server token is unset/empty.
        if (!is_string($token) || !is_string($secretToken) || $secretToken === '' || !hash_equals($secretToken, $token)) {
            log_message('warning', 'Sensors::setWeather - invalid or missing token');
            return $this->failUnauthorized('Invalid token');
        }

        $data = $this->request->getPost();

        if (empty($data)) {
            log_message('warning', 'Sensors::setWeather - empty POST payload');
            return $this->failValidationErrors('Empty data');
        }

        try {
            $parsedData = [
                'date'   => new DateTime('now'),
                ...$this->_parseMeasurements($data),
                'source' => RawWeatherDataModel::SOURCE_CUSTOMSTATION,
            ];

            $measurements = array_filter(
                array_diff_key($parsedData, ['date' => true, 'source' => true]),
                static fn ($value): bool => $value !== null
            );

            if (empty($measurements)) {
                log_message('warning', 'Sensors::setWeather - payload contains no known measurements');
                return $this->failValidationErrors('No measurements provided');
            }

            $this->weatherDataEntity->fill($parsedData);

            if (!$this->weatherDataModel->save($this->weatherDataEntity)) {
                log_message('warning', 'Sensors::setWeather - validation failed: ' . json_encode($this->weatherDataModel->errors()));
                return $this->failValidationErrors($this->weatherDataModel->errors());
            }

            return $this->respondCreated();
        } catch (Exception $e) {
            log_message('error', 'Sensors::setWeather - failed to save weather data: ' . $e->getMessage());
            return $this->failServerError('Internal server error.');
        }
    }

    /**
     * Turns the posted fields into database columns, each validated on its own.
     *
     * Wind is taken only from firmware that says it sends m/s and degrees (`fw` >= {@see self::WIND_UNITS_PAYLOAD_VERSION}).
     * The older firmware posts raw anemometer pulses as `ws` (several times the speed) and a sector number 0-7 as
     * `wd`; stored as m/s they would reach the observatory feed as strong wind and close its roof. Its other
     * measurements are kept.
     *
     * @param array<string, mixed> $data POST fields
     * @return array<string, float|int|null> Column => value (null when missing or invalid)
     */
    private function _parseMeasurements(array $data): array
    {
        $windInUnits = is_numeric($data['fw'] ?? null) && (int) $data['fw'] >= self::WIND_UNITS_PAYLOAD_VERSION;

        if (!$windInUnits && (isset($data['ws']) || isset($data['wd']))) {
            log_message('info', 'Sensors::setWeather - wind dropped: firmware without fw >= ' . self::WIND_UNITS_PAYLOAD_VERSION . ' sends pulses and sectors');
        }

        return [
            'temperature' => $this->_sanitize('t', $data['t'] ?? null, -80, 60),
            'pressure'    => $this->_sanitize('p', $this->_normalizePressure($data['p'] ?? null), 800, 1100, true),
            'humidity'    => $this->_sanitize('h', $data['h'] ?? null, 0, 100),
            'wind_speed'  => $windInUnits ? $this->_sanitize('ws', $data['ws'] ?? null, 0, 100, false, true) : null,
            'wind_deg'    => $windInUnits ? $this->_sanitize('wd', $data['wd'] ?? null, 0, 360, true) : null,
            'uv_index'    => $this->_sanitize('uv', $data['uv'] ?? null, 0, 20, false, true),
        ];
    }

    /**
     * Converts the posted pressure to whole hPa as stored in the database.
     *
     * The station firmware sends mmHg with one decimal (e.g. 752.3); values below 800 can only be mmHg,
     * since surface pressure in hPa never drops that low. Non-numeric input is passed through for validation to reject.
     *
     * @param mixed $pressure Raw POST value
     * @return mixed Pressure in hPa rounded to an integer, or the original value if it is not numeric
     */
    private function _normalizePressure(mixed $pressure): mixed
    {
        if (!is_numeric($pressure)) {
            return $pressure;
        }

        $value = (float) $pressure;

        return (int) round($value < 800 ? $value * 1.33322 : $value);
    }

    /**
     * Validates a single posted measurement so one bad sensor does not reject the whole reading.
     *
     * The limits mirror the validation rules of RawWeatherDataModel. A missing value stays null; a non-numeric or
     * out-of-range one is dropped (null) with a warning.
     *
     * @param string $field        POST field name (for the log)
     * @param mixed  $value        Raw value
     * @param float  $min          Lowest accepted value
     * @param float  $max          Highest accepted value
     * @param bool   $integer      Whether the value is stored as a whole number
     * @param bool   $clampNegative Clamp a negative value to 0 instead of dropping it
     * @return float|int|null
     */
    private function _sanitize(string $field, mixed $value, float $min, float $max, bool $integer = false, bool $clampNegative = false): float|int|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (!is_numeric($value)) {
            log_message('warning', "Sensors::setWeather - dropped non-numeric '{$field}'");
            return null;
        }

        $number = (float) $value;

        if ($clampNegative && $number < 0) {
            $number = 0.0;
        }

        if ($number < $min || $number > $max) {
            log_message('warning', "Sensors::setWeather - dropped out-of-range '{$field}': {$number}");
            return null;
        }

        // Two decimals: a tiny float (e.g. UV 0.00001) casts to "1.0E-5", which the model's `decimal` rule rejects
        // and would throw away the whole reading
        return $integer ? (int) round($number) : round($number, 2);
    }
}

<?php

namespace App\Controllers;

use App\Entities\WeatherData;
use App\Libraries\DateRangeValidator;
use App\Libraries\StationTime;
use App\Models\RawWeatherDataModel;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\RESTful\ResourceController;
use Exception;

/**
 * Class Heatmap
 *
 * Handles retrieval of time-series weather data grouped for heatmap visualisations.
 *
 * @package App\Controllers
 */
class Heatmap extends ResourceController
{
    protected $format = 'json';

    /**
     * One value per hour: the heatmap is an hour × day grid, so finer readings would only overlap in a cell.
     */
    private const GROUP_INTERVAL = '1 HOUR';

    protected RawWeatherDataModel $weatherDataModel;

    /**
     * Initialises the raw weather data model.
     */
    public function __construct()
    {
        $this->weatherDataModel = new RawWeatherDataModel();
    }

    /**
     * Returns time-bucketed weather data for a specific type and date range.
     *
     * Query parameters:
     *   - type (required): one of temperature, pressure, humidity, precipitation, clouds, wind_speed
     *   - start_date (required): start of the range (any strtotime-compatible string)
     *   - end_date (required): end of the range (any strtotime-compatible string)
     *
     * @return ResponseInterface
     * @throws Exception
     */
    public function getHeatmapData(): ResponseInterface
    {
        $type         = $this->request->getGet('type');
        $rawStartDate = $this->request->getGet('start_date');
        $rawEndDate   = $this->request->getGet('end_date');

        // Allowed weather parameter types
        $validTypes = ['temperature', 'pressure', 'humidity', 'precipitation', 'clouds', 'wind_speed'];

        // Validate type
        if (!$type || !in_array($type, $validTypes, strict: true)) {
            return $this->failValidationErrors('Invalid or missing type parameter. Valid values: ' . implode(', ', $validTypes));
        }

        $parsed = DateRangeValidator::parse($rawStartDate, $rawEndDate);

        if (is_string($parsed)) {
            return $this->failValidationErrors($parsed);
        }

        [$startTimestamp, $endTimestamp] = $parsed;

        // "Today" is a day of the station's time zone: compare the (midnight) start with the end of that day
        $stationToday     = StationTime::today();
        $currentTimestamp = strtotime($stationToday . ' 23:59:59');
        $minTimestamp     = strtotime('2020-01-01');

        if ($startTimestamp > $currentTimestamp || $startTimestamp < $minTimestamp) {
            return $this->failValidationErrors('Date is out of valid range. It cannot be in the future or before 2020-01-01.');
        }

        $rangeError = DateRangeValidator::checkOrderAndLength($startTimestamp, $endTimestamp);

        if ($rangeError !== null) {
            return $this->failValidationErrors($rangeError);
        }

        // Normalise dates to full days of the station's time zone (the client lays the grid out in local days),
        // then convert the boundaries to UTC, which the readings are stored in
        $startDate  = StationTime::toUtc(date('Y-m-d 00:00:00', $startTimestamp));
        $endDate    = StationTime::toUtc(date('Y-m-d 23:59:59', $endTimestamp));
        $rangeHours = ($endTimestamp - $startTimestamp) / 3600;

        try {
            return $this->_respondWithData($type, $startDate, $endDate, $startTimestamp, $endTimestamp, $rangeHours, $stationToday);
        } catch (Exception $e) {
            log_message('error', 'Heatmap::getHeatmapData error: ' . $e->getMessage());
            return $this->failServerError('An error occurred while retrieving heatmap data.');
        }
    }

    /**
     * Loads the heatmap rows (through the response cache for ranges above 48 hours) and builds the response.
     *
     * @param string $type           Validated weather field.
     * @param string $startDate      Range start in UTC (Y-m-d H:i:s).
     * @param string $endDate        Range end in UTC (Y-m-d H:i:s).
     * @param int    $startTimestamp Requested start (its date part is a station-local date).
     * @param int    $endTimestamp   Requested end (its date part is a station-local date).
     * @param float  $rangeHours     Requested range length in hours.
     * @param string $stationToday   Today's date (Y-m-d) in the station's time zone.
     * @return ResponseInterface
     */
    private function _respondWithData(
        string $type,
        string $startDate,
        string $endDate,
        int $startTimestamp,
        int $endTimestamp,
        float $rangeHours,
        string $stationToday
    ): ResponseInterface {
        // Disable caching for short ranges (≤48 h) due to timezone differences
        if ($rangeHours <= StationTime::CACHE_MIN_RANGE_HOURS) {
            $rawData = $this->weatherDataModel->getWeatherHistoryGrouped($startDate, $endDate, self::GROUP_INTERVAL, $type);

            if (empty($rawData)) {
                return $this->failNotFound('No data found for the given date range and type');
            }

            $result = [];
            foreach ($rawData as $data) {
                $result[] = new WeatherData($data);
            }

            return $this->respond($result);
        }

        $cacheKey = 'heatmap_hourly_' . hash('sha256', $type . '_' . date('Y-m-d', $startTimestamp) . '_' . date('Y-m-d', $endTimestamp));
        $rawData  = cache()->get($cacheKey);

        if (!is_array($rawData)) {
            $rawData = $this->weatherDataModel->getWeatherHistoryGrouped($startDate, $endDate, self::GROUP_INTERVAL, $type);

            if (!empty($rawData)) {
                cache()->save($cacheKey, $rawData, StationTime::cacheTtl(date('Y-m-d', $endTimestamp), $stationToday));
            }
        }

        if (empty($rawData)) {
            return $this->failNotFound('No data found for the given date range and type');
        }

        $result = [];

        foreach ($rawData as $data) {
            $result[] = new WeatherData($data);
        }

        return $this->respond($result);
    }
}

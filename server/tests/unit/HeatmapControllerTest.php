<?php

use App\Controllers\Heatmap;
use App\Models\RawWeatherDataModel;
use CodeIgniter\Test\CIUnitTestCase;
use CodeIgniter\Test\ControllerTestTrait;
use CodeIgniter\Test\FeatureTestTrait;

/**
 * Tests for App\Controllers\Heatmap.
 *
 * Validation failures are tested via FeatureTestTrait.
 * The happy path uses ControllerTestTrait with a mocked model.
 *
 * @internal
 */
final class HeatmapControllerTest extends CIUnitTestCase
{
    use ControllerTestTrait, FeatureTestTrait {
        ControllerTestTrait::withBody insteadof FeatureTestTrait;
        FeatureTestTrait::withBody as featureWithBody;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpControllerTestTrait();
    }

    // -------------------------------------------------------------------------
    // Validation — tested via FeatureTestTrait HTTP calls
    // -------------------------------------------------------------------------

    public function testMissingTypeReturns400(): void
    {
        $result = $this->get('heatmap', [
            'start_date' => '2024-01-01',
            'end_date'   => '2024-01-31',
        ]);
        $result->assertStatus(400);
    }

    public function testInvalidTypeReturns400(): void
    {
        $result = $this->get('heatmap', [
            'type'       => 'invalid_type',
            'start_date' => '2024-01-01',
            'end_date'   => '2024-01-31',
        ]);
        $result->assertStatus(400);
    }

    public function testMissingStartDateReturns400(): void
    {
        $result = $this->get('heatmap', [
            'type'     => 'temperature',
            'end_date' => '2024-01-31',
        ]);
        $result->assertStatus(400);
    }

    public function testMissingEndDateReturns400(): void
    {
        $result = $this->get('heatmap', [
            'type'       => 'temperature',
            'start_date' => '2024-01-01',
        ]);
        $result->assertStatus(400);
    }

    public function testFutureDateReturns400(): void
    {
        $result = $this->get('heatmap', [
            'type'       => 'temperature',
            'start_date' => '2099-01-01',
            'end_date'   => '2099-01-31',
        ]);
        $result->assertStatus(400);
    }

    public function testDateBefore2020Returns400(): void
    {
        $result = $this->get('heatmap', [
            'type'       => 'temperature',
            'start_date' => '2019-12-31',
            'end_date'   => '2020-01-01',
        ]);
        $result->assertStatus(400);
    }

    /**
     * SEC-14: Date range exceeding 366 days must return 400.
     */
    public function testDateRangeExceeding366DaysReturns400(): void
    {
        $result = $this->get('heatmap', [
            'type'       => 'temperature',
            'start_date' => '2022-01-01',
            'end_date'   => '2023-02-05',  // ~400 days
        ]);
        $result->assertStatus(400);
    }

    // -------------------------------------------------------------------------
    // Happy path — ControllerTestTrait with mocked model
    // -------------------------------------------------------------------------

    /**
     * Valid parameters with no data in the model → 404.
     */
    public function testValidParamsButNoDataReturns404(): void
    {
        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->method('getWeatherHistoryGrouped')->willReturn([]);

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-01-01&end_date=2023-01-31', $get);
        $this->request->setGlobal('get', $get);

        $result = $this->execute('getHeatmapData');
        $this->assertSame(404, $result->response()->getStatusCode());
    }

    /**
     * A failing model query is logged and answered with 500, not left to the framework handler.
     */
    public function testModelExceptionReturns500(): void
    {
        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->method('getWeatherHistoryGrouped')->willThrowException(new \RuntimeException('db down'));

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-01-01&end_date=2023-01-31', $get);
        $this->request->setGlobal('get', $get);

        $result = $this->execute('getHeatmapData');
        $this->assertSame(500, $result->response()->getStatusCode());
    }

    /**
     * Valid parameters with data → 200 JSON array.
     */
    public function testValidParamsWithDataReturns200(): void
    {
        $fakeRow = ['date' => '2023-01-01 10:00:00', 'temperature' => 5.0];

        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->method('getWeatherHistoryGrouped')->willReturn([$fakeRow]);

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-01-01&end_date=2023-01-31', $get);
        $this->request->setGlobal('get', $get);

        $result = $this->execute('getHeatmapData');
        $this->assertSame(200, $result->response()->getStatusCode());

        $body = json_decode((string) $result->response()->getBody(), true);
        $this->assertIsArray($body);
        $this->assertCount(1, $body);
    }

    /**
     * The heatmap is an hour × day grid: the data is grouped by hour, one value per cell.
     */
    public function testDataIsGroupedByHour(): void
    {
        cache()->clean();

        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->expects($this->once())
            ->method('getWeatherHistoryGrouped')
            ->with('2022-12-31 19:00:00', '2023-01-31 18:59:59', '1 HOUR', 'temperature')
            ->willReturn([['date' => '2023-01-01 10:00:00', 'temperature' => 5.0]]);

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-01-01&end_date=2023-01-31', $get);
        $this->request->setGlobal('get', $get);

        $this->assertSame(200, $this->execute('getHeatmapData')->response()->getStatusCode());
    }

    // -------------------------------------------------------------------------
    // Caching behaviour
    // -------------------------------------------------------------------------

    /**
     * When a cache entry already exists, getHeatmapData() must use it without
     * calling the model and still return a 200 JSON array.
     */
    public function testGetHeatmapDataReturnsCachedDataWithout200(): void
    {
        $fakeRow  = ['date' => '2023-01-01 10:10:00', 'temperature' => 5.0];
        $cacheKey = 'heatmap_hourly_' . hash('sha256', 'temperature_2023-01-01_2023-01-31');

        // Pre-seed the cache with the raw row array.
        cache()->save($cacheKey, [$fakeRow], 0);

        // Model must NOT be called when cache is warm.
        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->expects($this->never())->method('getWeatherHistoryGrouped');

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-01-01&end_date=2023-01-31', $get);
        $this->request->setGlobal('get', $get);

        $result = $this->execute('getHeatmapData');
        $this->assertSame(200, $result->response()->getStatusCode());

        $body = json_decode((string) $result->response()->getBody(), true);
        $this->assertIsArray($body);
        $this->assertCount(1, $body);

        // Clean up.
        cache()->delete($cacheKey);
    }

    /**
     * Today of the station is not "in the future", even when the UTC date is still yesterday.
     */
    public function testTodayOfStationIsAccepted(): void
    {
        $today = (new \DateTimeImmutable('now', new \DateTimeZone(config(\Config\App::class)->stationTimezone)))->format('Y-m-d');

        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->method('getWeatherHistoryGrouped')->willReturn([['date' => $today . ' 00:00:00', 'temperature' => 1.0]]);

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        $this->request->setGlobal('get', ['type' => 'temperature', 'start_date' => $today, 'end_date' => $today]);

        $this->assertSame(200, $this->execute('getHeatmapData')->response()->getStatusCode());
    }

    /**
     * Empty model result (no data) must NOT be cached; a subsequent cold call must
     * still hit the model.
     */
    public function testEmptyDataIsNotCached(): void
    {
        $mockModel = $this->createMock(RawWeatherDataModel::class);
        // Called twice — first warm miss, second warm miss (nothing was cached).
        $mockModel->expects($this->exactly(2))
            ->method('getWeatherHistoryGrouped')
            ->willReturn([]);

        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-06-01&end_date=2023-06-30', $get);
        $this->request->setGlobal('get', $get);

        // First call.
        $this->execute('getHeatmapData');

        // Second call — must re-execute the model, not read from cache.
        $this->controller(Heatmap::class);
        $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);
        $this->request->setMethod('GET');
        $this->request->setGlobal('get', $get);
        $this->execute('getHeatmapData');
    }

    /**
     * All valid weather types are accepted (do not produce a type-error 400).
     */
    public function testAllValidTypesAreAccepted(): void
    {
        $validTypes = ['temperature', 'pressure', 'humidity', 'precipitation', 'clouds', 'wind_speed'];

        $mockModel = $this->createMock(RawWeatherDataModel::class);
        $mockModel->method('getWeatherHistoryGrouped')->willReturn([]);

        foreach ($validTypes as $type) {
            $this->controller(Heatmap::class);
            $this->setPrivateProperty($this->controller, 'weatherDataModel', $mockModel);

            $this->request->setMethod('GET');
            parse_str("type={$type}&start_date=2023-01-01&end_date=2023-01-31", $get);
            $this->request->setGlobal('get', $get);

            $result = $this->execute('getHeatmapData');

            // A type-error returns 400 with an "Invalid or missing type" message.
            // Any other status (e.g. 404 for no data) is acceptable.
            $body = json_decode((string) $result->response()->getBody(), true);
            $isTypeError = isset($body['messages']['error']) &&
                str_contains((string) $body['messages']['error'], 'Invalid or missing type');

            $this->assertFalse($isTypeError, "Type '{$type}' must not produce a type-validation error");
        }
    }

    public function testEndDateBeforeStartDateReturns400(): void
    {
        $this->controller(\App\Controllers\Heatmap::class);
        $this->request->setMethod('GET');
        parse_str('type=temperature&start_date=2023-02-10&end_date=2023-01-01', $get);
        $this->request->setGlobal('get', $get);

        $result = $this->execute('getHeatmapData');
        $this->assertSame(400, $result->response()->getStatusCode());
    }
}

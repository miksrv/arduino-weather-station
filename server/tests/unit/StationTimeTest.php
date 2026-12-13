<?php

use App\Libraries\StationTime;
use CodeIgniter\Test\CIUnitTestCase;
use Config\App;

/**
 * Tests for App\Libraries\StationTime.
 *
 * @internal
 */
final class StationTimeTest extends CIUnitTestCase
{
    public function testConstants(): void
    {
        $this->assertSame(5 * 60, StationTime::CACHE_TTL_CURRENT);
        $this->assertSame(60 * 60, StationTime::CACHE_TTL_RECENT);
        $this->assertSame(604800, StationTime::CACHE_TTL_HISTORICAL);
        $this->assertSame(48, StationTime::CACHE_MIN_RANGE_HOURS);
        $this->assertSame(7, StationTime::CACHE_RECENT_DAYS_THRESHOLD);
    }

    public function testTodayIsTheStationDate(): void
    {
        $expected = (new DateTimeImmutable('now', new DateTimeZone(config(App::class)->stationTimezone)))->format('Y-m-d');

        $this->assertSame($expected, StationTime::today());
    }

    public function testToUtcShiftsByTheStationOffset(): void
    {
        $config   = config(App::class);
        $previous = $config->stationTimezone;
        $config->stationTimezone = 'Asia/Yekaterinburg'; // UTC+5, no DST

        try {
            $this->assertSame('2024-03-09 19:00:00', StationTime::toUtc('2024-03-10 00:00:00'));
            $this->assertSame('2024-03-10 18:59:59', StationTime::toUtc('2024-03-10 23:59:59'));
        } finally {
            $config->stationTimezone = $previous;
        }
    }

    /**
     * TTL depends on how close the range end is to today.
     */
    public function testCacheTtlDependsOnRangeEnd(): void
    {
        $today = '2026-06-15';

        $this->assertSame(StationTime::CACHE_TTL_CURRENT, StationTime::cacheTtl('2026-06-15', $today));
        $this->assertSame(StationTime::CACHE_TTL_CURRENT, StationTime::cacheTtl('2026-06-16', $today));
        $this->assertSame(StationTime::CACHE_TTL_RECENT, StationTime::cacheTtl('2026-06-14', $today));
        $this->assertSame(StationTime::CACHE_TTL_RECENT, StationTime::cacheTtl('2026-06-08', $today));
        $this->assertSame(StationTime::CACHE_TTL_HISTORICAL, StationTime::cacheTtl('2026-06-07', $today));
        $this->assertSame(StationTime::CACHE_TTL_HISTORICAL, StationTime::cacheTtl('2020-01-01', $today));
    }
}

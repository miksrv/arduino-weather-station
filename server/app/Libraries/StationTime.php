<?php

namespace App\Libraries;

use Config\App;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Class StationTime
 *
 * Station-timezone helpers and the response-cache TTL policy shared by the controllers that serve
 * date-range data (History, Heatmap, Precipitation). Readings are stored in UTC, while clients
 * send and display days of the station's time zone.
 *
 * @package App\Libraries
 */
class StationTime
{
    /** @var int Cache TTL for ranges that include today of the station (5 minutes; the client polls them) */
    public const CACHE_TTL_CURRENT = 5 * 60;

    /** @var int Cache TTL for ranges ending within the last few days (1 hour) */
    public const CACHE_TTL_RECENT = 60 * 60;

    /** @var int Cache TTL for purely historical requests (7 days; always finite so rebuilt aggregates show up) */
    public const CACHE_TTL_HISTORICAL = 7 * 24 * 60 * 60;

    /** @var int Minimum range in hours to enable caching */
    public const CACHE_MIN_RANGE_HOURS = 48;

    /** @var int Number of days to consider data as "recent" (not fully historical) */
    public const CACHE_RECENT_DAYS_THRESHOLD = 7;

    /**
     * Returns today's date (Y-m-d) in the station's time zone.
     *
     * @return string
     */
    public static function today(): string
    {
        return (new DateTimeImmutable('now', self::_zone()))->format('Y-m-d');
    }

    /**
     * Converts a date-time of the station's time zone to a UTC Y-m-d H:i:s string.
     *
     * @param string $stationDateTime Date-time in the station's time zone.
     * @return string The same instant in UTC.
     */
    public static function toUtc(string $stationDateTime): string
    {
        return (new DateTimeImmutable($stationDateTime, self::_zone()))
            ->setTimezone(new DateTimeZone('UTC'))
            ->format('Y-m-d H:i:s');
    }

    /**
     * Picks the cache TTL by how close the last day of a range is to today.
     *
     * @param string $endDay Last day of the range (Y-m-d).
     * @param string $today  Today's date (Y-m-d) in the station's time zone.
     * @return int TTL in seconds.
     */
    public static function cacheTtl(string $endDay, string $today): int
    {
        if ($endDay >= $today) {
            return self::CACHE_TTL_CURRENT;
        }

        $threshold = date('Y-m-d', strtotime($today . ' -' . self::CACHE_RECENT_DAYS_THRESHOLD . ' days'));

        return $endDay >= $threshold ? self::CACHE_TTL_RECENT : self::CACHE_TTL_HISTORICAL;
    }

    /**
     * @return DateTimeZone The station's time zone.
     */
    private static function _zone(): DateTimeZone
    {
        return new DateTimeZone(config(App::class)->stationTimezone);
    }
}

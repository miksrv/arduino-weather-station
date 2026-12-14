<?php

namespace App\Libraries;

/**
 * Class DateRangeValidator
 *
 * The start_date / end_date query-parameter checks shared by the History and Heatmap controllers.
 * Both return a validation message on failure, which the controller passes to failValidationErrors().
 *
 * @package App\Libraries
 */
class DateRangeValidator
{
    /** @var int Maximum length of a requested range in days */
    public const MAX_RANGE_DAYS = 366;

    /**
     * Checks that both parameters are present, are strings and parse as dates.
     *
     * @param mixed $startDate Raw start_date query value.
     * @param mixed $endDate   Raw end_date query value.
     * @return array{0: int, 1: int}|string [startTimestamp, endTimestamp], or an error message.
     */
    public static function parse(mixed $startDate, mixed $endDate): array|string
    {
        if (!$startDate || !$endDate) {
            return 'Missing required parameters: start_date or end_date';
        }

        if (!is_string($startDate) || !is_string($endDate)) {
            return 'Invalid date format';
        }

        $startTimestamp = strtotime($startDate);
        $endTimestamp   = strtotime($endDate);

        if ($startTimestamp === false || $endTimestamp === false) {
            return 'Invalid date format';
        }

        return [$startTimestamp, $endTimestamp];
    }

    /**
     * Checks that the range is not reversed and not longer than MAX_RANGE_DAYS.
     *
     * @param int $startTimestamp Range start.
     * @param int $endTimestamp   Range end.
     * @return string|null Error message, or null when the range is valid.
     */
    public static function checkOrderAndLength(int $startTimestamp, int $endTimestamp): ?string
    {
        if ($endTimestamp < $startTimestamp) {
            return 'end_date cannot be earlier than start_date';
        }

        if ($endTimestamp - $startTimestamp > self::MAX_RANGE_DAYS * 86400) {
            return 'Date range cannot exceed ' . self::MAX_RANGE_DAYS . ' days.';
        }

        return null;
    }
}

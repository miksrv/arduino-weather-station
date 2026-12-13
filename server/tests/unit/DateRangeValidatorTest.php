<?php

use App\Libraries\DateRangeValidator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * Tests for App\Libraries\DateRangeValidator.
 *
 * @internal
 */
final class DateRangeValidatorTest extends CIUnitTestCase
{
    public function testParseReturnsTimestamps(): void
    {
        $result = DateRangeValidator::parse('2024-01-01', '2024-01-02');

        $this->assertSame([strtotime('2024-01-01'), strtotime('2024-01-02')], $result);
    }

    public function testParseRejectsMissingParameters(): void
    {
        $message = 'Missing required parameters: start_date or end_date';

        $this->assertSame($message, DateRangeValidator::parse(null, '2024-01-02'));
        $this->assertSame($message, DateRangeValidator::parse('2024-01-01', ''));
    }

    public function testParseRejectsNonStringsAndUnparsableDates(): void
    {
        $this->assertSame('Invalid date format', DateRangeValidator::parse(['2024-01-01'], '2024-01-02'));
        $this->assertSame('Invalid date format', DateRangeValidator::parse('not-a-date', '2024-01-02'));
    }

    public function testCheckOrderAndLength(): void
    {
        $start = strtotime('2024-01-01');

        $this->assertNull(DateRangeValidator::checkOrderAndLength($start, $start));
        $this->assertNull(DateRangeValidator::checkOrderAndLength($start, $start + 366 * 86400));
        $this->assertSame(
            'end_date cannot be earlier than start_date',
            DateRangeValidator::checkOrderAndLength($start, $start - 1)
        );
        $this->assertSame(
            'Date range cannot exceed 366 days.',
            DateRangeValidator::checkOrderAndLength($start, $start + 366 * 86400 + 1)
        );
    }
}

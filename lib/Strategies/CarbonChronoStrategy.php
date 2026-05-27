<?php

namespace PHPNomad\Carbon\Integration\Strategies;

use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPNomad\Chrono\Interfaces\CanAddInterval;
use PHPNomad\Chrono\Interfaces\CanApplyModifier;
use PHPNomad\Chrono\Interfaces\CanCheckBetween;
use PHPNomad\Chrono\Interfaces\CanCheckIfFuture;
use PHPNomad\Chrono\Interfaces\CanCheckIfPast;
use PHPNomad\Chrono\Interfaces\CanCheckIfWeekday;
use PHPNomad\Chrono\Interfaces\CanCheckIfWeekend;
use PHPNomad\Chrono\Interfaces\CanCheckSameDay;
use PHPNomad\Chrono\Interfaces\CanCheckSameMonth;
use PHPNomad\Chrono\Interfaces\CanCheckSameYear;
use PHPNomad\Chrono\Interfaces\CanFormatDate;
use PHPNomad\Chrono\Interfaces\CanFormatLocalizedDate;
use PHPNomad\Chrono\Interfaces\CanFormatRelativeTime;
use PHPNomad\Chrono\Interfaces\CanGetDifference;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInDays;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInHours;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInMinutes;
use PHPNomad\Chrono\Interfaces\CanGetDifferenceInSeconds;
use PHPNomad\Chrono\Interfaces\CanGetEndOfDay;
use PHPNomad\Chrono\Interfaces\CanGetEndOfMonth;
use PHPNomad\Chrono\Interfaces\CanGetEndOfYear;
use PHPNomad\Chrono\Interfaces\CanGetStartOfDay;
use PHPNomad\Chrono\Interfaces\CanGetStartOfMonth;
use PHPNomad\Chrono\Interfaces\CanGetStartOfYear;
use PHPNomad\Chrono\Interfaces\CanParseDate;
use PHPNomad\Chrono\Interfaces\CanParseDateWithFormat;
use PHPNomad\Chrono\Interfaces\CanSubtractInterval;
use PHPNomad\Chrono\Interfaces\ClockStrategy;
use PHPNomad\Chrono\Interfaces\HasTimezone;

/**
 * Single Carbon-backed concrete that implements every non-model
 * interface in phpnomad/chrono.
 *
 * Carbon's CarbonImmutable extends DateTimeImmutable so all
 * chrono signatures (DateTimeImmutable in and out) line up natively.
 * Locale and timezone are optional constructor parameters — locale
 * is honored by formatLocalized() and relative(); timezone is the
 * default used by now() and reported by getTimezone() when no
 * explicit timezone is set on the platform.
 */
class CarbonChronoStrategy implements
    ClockStrategy,
    HasTimezone,
    CanCheckIfPast,
    CanCheckIfFuture,
    CanCheckIfWeekend,
    CanCheckIfWeekday,
    CanCheckSameDay,
    CanCheckSameMonth,
    CanCheckSameYear,
    CanCheckBetween,
    CanApplyModifier,
    CanAddInterval,
    CanSubtractInterval,
    CanGetStartOfDay,
    CanGetEndOfDay,
    CanGetStartOfMonth,
    CanGetEndOfMonth,
    CanGetStartOfYear,
    CanGetEndOfYear,
    CanGetDifference,
    CanGetDifferenceInDays,
    CanGetDifferenceInHours,
    CanGetDifferenceInMinutes,
    CanGetDifferenceInSeconds,
    CanParseDate,
    CanParseDateWithFormat,
    CanFormatDate,
    CanFormatLocalizedDate,
    CanFormatRelativeTime
{
    public function __construct(
        protected ?DateTimeZone $timezone = null,
        protected string $locale = 'en'
    ) {
    }

    public function now(): DateTimeImmutable
    {
        return CarbonImmutable::now($this->timezone);
    }

    public function getTimezone(): DateTimeZone
    {
        return $this->timezone ?? new DateTimeZone(date_default_timezone_get());
    }

    public function isPast(DateTimeImmutable $instant): bool
    {
        return $instant < $this->now();
    }

    public function isFuture(DateTimeImmutable $instant): bool
    {
        return $instant > $this->now();
    }

    public function isWeekend(DateTimeImmutable $instant): bool
    {
        return CarbonImmutable::instance($instant)->isWeekend();
    }

    public function isWeekday(DateTimeImmutable $instant): bool
    {
        return CarbonImmutable::instance($instant)->isWeekday();
    }

    public function isSameDay(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return CarbonImmutable::instance($a)->isSameDay($b);
    }

    public function isSameMonth(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return CarbonImmutable::instance($a)->isSameMonth($b);
    }

    public function isSameYear(DateTimeImmutable $a, DateTimeImmutable $b): bool
    {
        return CarbonImmutable::instance($a)->isSameYear($b);
    }

    /**
     * Inclusive on both bounds, matching Carbon's between() default.
     */
    public function isBetween(
        DateTimeImmutable $instant,
        DateTimeImmutable $start,
        DateTimeImmutable $end
    ): bool {
        return CarbonImmutable::instance($instant)->between($start, $end, true);
    }

    public function apply(DateTimeImmutable $instant, string $modifier): DateTimeImmutable
    {
        $result = $instant->modify($modifier);
        if ($result === false) {
            throw new InvalidArgumentException("Invalid modifier: '$modifier'");
        }
        return $result;
    }

    public function add(DateTimeImmutable $instant, DateInterval $interval): DateTimeImmutable
    {
        return $instant->add($interval);
    }

    public function subtract(DateTimeImmutable $instant, DateInterval $interval): DateTimeImmutable
    {
        return $instant->sub($interval);
    }

    public function startOfDay(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->startOfDay();
    }

    public function endOfDay(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->endOfDay();
    }

    public function startOfMonth(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->startOfMonth();
    }

    public function endOfMonth(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->endOfMonth();
    }

    public function startOfYear(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->startOfYear();
    }

    public function endOfYear(DateTimeImmutable $instant): DateTimeImmutable
    {
        return CarbonImmutable::instance($instant)->endOfYear();
    }

    public function diff(DateTimeImmutable $a, DateTimeImmutable $b): DateInterval
    {
        return $a->diff($b);
    }

    public function diffInDays(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) CarbonImmutable::instance($a)->diffInDays($b, false);
    }

    public function diffInHours(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) CarbonImmutable::instance($a)->diffInHours($b, false);
    }

    public function diffInMinutes(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) CarbonImmutable::instance($a)->diffInMinutes($b, false);
    }

    public function diffInSeconds(DateTimeImmutable $a, DateTimeImmutable $b): int
    {
        return (int) CarbonImmutable::instance($a)->diffInSeconds($b, false);
    }

    public function parse(string $expression): DateTimeImmutable
    {
        return CarbonImmutable::parse($expression);
    }

    public function parseFormat(string $expression, string $format): DateTimeImmutable
    {
        $result = CarbonImmutable::createFromFormat($format, $expression);
        if ($result === false) {
            throw new InvalidArgumentException("Cannot parse '$expression' against format '$format'");
        }
        return $result;
    }

    public function format(DateTimeImmutable $instant, string $format): string
    {
        return $instant->format($format);
    }

    public function formatLocalized(DateTimeImmutable $instant, string $format): string
    {
        return CarbonImmutable::instance($instant)->locale($this->locale)->translatedFormat($format);
    }

    public function relative(DateTimeImmutable $instant): string
    {
        return CarbonImmutable::instance($instant)->locale($this->locale)->diffForHumans();
    }
}

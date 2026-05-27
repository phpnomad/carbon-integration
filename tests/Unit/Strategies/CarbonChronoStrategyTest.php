<?php

namespace PHPNomad\Carbon\Integration\Tests\Unit\Strategies;

use Carbon\CarbonImmutable;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PHPNomad\Carbon\Integration\Strategies\CarbonChronoStrategy;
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
use PHPUnit\Framework\TestCase;

final class CarbonChronoStrategyTest extends TestCase
{
    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();
        parent::tearDown();
    }

    public function testImplementsEveryChronoInterfaceInTheCatalog(): void
    {
        $strategy = new CarbonChronoStrategy();

        $contracts = [
            ClockStrategy::class,
            HasTimezone::class,
            CanCheckIfPast::class,
            CanCheckIfFuture::class,
            CanCheckIfWeekend::class,
            CanCheckIfWeekday::class,
            CanCheckSameDay::class,
            CanCheckSameMonth::class,
            CanCheckSameYear::class,
            CanCheckBetween::class,
            CanApplyModifier::class,
            CanAddInterval::class,
            CanSubtractInterval::class,
            CanGetStartOfDay::class,
            CanGetEndOfDay::class,
            CanGetStartOfMonth::class,
            CanGetEndOfMonth::class,
            CanGetStartOfYear::class,
            CanGetEndOfYear::class,
            CanGetDifference::class,
            CanGetDifferenceInDays::class,
            CanGetDifferenceInHours::class,
            CanGetDifferenceInMinutes::class,
            CanGetDifferenceInSeconds::class,
            CanParseDate::class,
            CanParseDateWithFormat::class,
            CanFormatDate::class,
            CanFormatLocalizedDate::class,
            CanFormatRelativeTime::class,
        ];

        foreach ($contracts as $contract) {
            $this->assertInstanceOf($contract, $strategy, "CarbonChronoStrategy does not implement $contract");
        }
    }

    public function testNowReturnsDateTimeImmutable(): void
    {
        $this->assertInstanceOf(DateTimeImmutable::class, (new CarbonChronoStrategy())->now());
    }

    public function testNowHonorsCarbonTestNow(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $now = (new CarbonChronoStrategy())->now();

        $this->assertSame('2026-05-27 12:00:00', $now->format('Y-m-d H:i:s'));
    }

    public function testNowUsesInjectedTimezone(): void
    {
        $strategy = new CarbonChronoStrategy(new DateTimeZone('America/Chicago'));

        $this->assertSame('America/Chicago', $strategy->now()->getTimezone()->getName());
    }

    public function testGetTimezoneReturnsInjectedTimezone(): void
    {
        $strategy = new CarbonChronoStrategy(new DateTimeZone('Europe/Berlin'));

        $this->assertSame('Europe/Berlin', $strategy->getTimezone()->getName());
    }

    public function testGetTimezoneFallsBackToSystemDefault(): void
    {
        $strategy = new CarbonChronoStrategy();

        $this->assertSame(date_default_timezone_get(), $strategy->getTimezone()->getName());
    }

    public function testIsPastReturnsTrueForPastInstant(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $this->assertTrue((new CarbonChronoStrategy())->isPast(new DateTimeImmutable('2026-05-27 11:00:00')));
    }

    public function testIsPastReturnsFalseForFutureInstant(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $this->assertFalse((new CarbonChronoStrategy())->isPast(new DateTimeImmutable('2026-05-27 13:00:00')));
    }

    public function testIsFutureReturnsTrueForFutureInstant(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $this->assertTrue((new CarbonChronoStrategy())->isFuture(new DateTimeImmutable('2026-05-27 13:00:00')));
    }

    public function testIsFutureReturnsFalseForPastInstant(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $this->assertFalse((new CarbonChronoStrategy())->isFuture(new DateTimeImmutable('2026-05-27 11:00:00')));
    }

    public function testIsWeekendIdentifiesSaturday(): void
    {
        // 2026-05-30 is a Saturday.
        $this->assertTrue((new CarbonChronoStrategy())->isWeekend(new DateTimeImmutable('2026-05-30')));
    }

    public function testIsWeekendRejectsTuesday(): void
    {
        // 2026-05-26 is a Tuesday.
        $this->assertFalse((new CarbonChronoStrategy())->isWeekend(new DateTimeImmutable('2026-05-26')));
    }

    public function testIsWeekdayIdentifiesTuesday(): void
    {
        $this->assertTrue((new CarbonChronoStrategy())->isWeekday(new DateTimeImmutable('2026-05-26')));
    }

    public function testIsWeekdayRejectsSunday(): void
    {
        // 2026-05-31 is a Sunday.
        $this->assertFalse((new CarbonChronoStrategy())->isWeekday(new DateTimeImmutable('2026-05-31')));
    }

    public function testIsSameDayDetectsMatch(): void
    {
        $a = new DateTimeImmutable('2026-05-27 08:00:00');
        $b = new DateTimeImmutable('2026-05-27 22:30:00');

        $this->assertTrue((new CarbonChronoStrategy())->isSameDay($a, $b));
    }

    public function testIsSameDayDetectsMismatch(): void
    {
        $a = new DateTimeImmutable('2026-05-27 23:59:00');
        $b = new DateTimeImmutable('2026-05-28 00:01:00');

        $this->assertFalse((new CarbonChronoStrategy())->isSameDay($a, $b));
    }

    public function testIsSameMonth(): void
    {
        $strategy = new CarbonChronoStrategy();

        $this->assertTrue($strategy->isSameMonth(new DateTimeImmutable('2026-05-01'), new DateTimeImmutable('2026-05-31')));
        $this->assertFalse($strategy->isSameMonth(new DateTimeImmutable('2026-05-31'), new DateTimeImmutable('2026-06-01')));
    }

    public function testIsSameYear(): void
    {
        $strategy = new CarbonChronoStrategy();

        $this->assertTrue($strategy->isSameYear(new DateTimeImmutable('2026-01-01'), new DateTimeImmutable('2026-12-31')));
        $this->assertFalse($strategy->isSameYear(new DateTimeImmutable('2026-12-31'), new DateTimeImmutable('2027-01-01')));
    }

    public function testIsBetweenIsInclusive(): void
    {
        $strategy = new CarbonChronoStrategy();
        $start = new DateTimeImmutable('2026-05-01');
        $end = new DateTimeImmutable('2026-05-31');

        $this->assertTrue($strategy->isBetween(new DateTimeImmutable('2026-05-15'), $start, $end));
        $this->assertTrue($strategy->isBetween($start, $start, $end));
        $this->assertTrue($strategy->isBetween($end, $start, $end));
        $this->assertFalse($strategy->isBetween(new DateTimeImmutable('2026-06-01'), $start, $end));
    }

    public function testApplyModifier(): void
    {
        $strategy = new CarbonChronoStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $this->assertSame('2026-05-28 12:00:00', $strategy->apply($start, '+1 day')->format('Y-m-d H:i:s'));
        $this->assertSame('2026-05-27 11:00:00', $strategy->apply($start, '-1 hour')->format('Y-m-d H:i:s'));
    }

    public function testAddInterval(): void
    {
        $strategy = new CarbonChronoStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $result = $strategy->add($start, new DateInterval('P7D'));

        $this->assertSame('2026-06-03 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testSubtractInterval(): void
    {
        $strategy = new CarbonChronoStrategy();
        $start = new DateTimeImmutable('2026-05-27 12:00:00');

        $result = $strategy->subtract($start, new DateInterval('P7D'));

        $this->assertSame('2026-05-20 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testStartOfDayAndEndOfDay(): void
    {
        $strategy = new CarbonChronoStrategy();
        $instant = new DateTimeImmutable('2026-05-27 12:34:56');

        $this->assertSame('2026-05-27 00:00:00', $strategy->startOfDay($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-05-27 23:59:59', $strategy->endOfDay($instant)->format('Y-m-d H:i:s'));
    }

    public function testStartOfMonthAndEndOfMonth(): void
    {
        $strategy = new CarbonChronoStrategy();
        $instant = new DateTimeImmutable('2026-02-15 12:34:56');

        $this->assertSame('2026-02-01 00:00:00', $strategy->startOfMonth($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-02-28 23:59:59', $strategy->endOfMonth($instant)->format('Y-m-d H:i:s'));
    }

    public function testStartOfYearAndEndOfYear(): void
    {
        $strategy = new CarbonChronoStrategy();
        $instant = new DateTimeImmutable('2026-05-27 12:34:56');

        $this->assertSame('2026-01-01 00:00:00', $strategy->startOfYear($instant)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-12-31 23:59:59', $strategy->endOfYear($instant)->format('Y-m-d H:i:s'));
    }

    public function testDiffReturnsDateInterval(): void
    {
        $strategy = new CarbonChronoStrategy();
        $a = new DateTimeImmutable('2026-05-01');
        $b = new DateTimeImmutable('2026-05-08');

        $diff = $strategy->diff($a, $b);

        $this->assertInstanceOf(DateInterval::class, $diff);
        $this->assertSame(7, $diff->days);
    }

    public function testDiffInDaysIsSigned(): void
    {
        $strategy = new CarbonChronoStrategy();
        $a = new DateTimeImmutable('2026-05-01');
        $b = new DateTimeImmutable('2026-05-08');

        $this->assertSame(7, $strategy->diffInDays($a, $b));
        $this->assertSame(-7, $strategy->diffInDays($b, $a));
    }

    public function testDiffInHours(): void
    {
        $strategy = new CarbonChronoStrategy();
        $a = new DateTimeImmutable('2026-05-27 08:00:00');
        $b = new DateTimeImmutable('2026-05-27 14:00:00');

        $this->assertSame(6, $strategy->diffInHours($a, $b));
    }

    public function testDiffInMinutes(): void
    {
        $strategy = new CarbonChronoStrategy();
        $a = new DateTimeImmutable('2026-05-27 12:00:00');
        $b = new DateTimeImmutable('2026-05-27 12:30:00');

        $this->assertSame(30, $strategy->diffInMinutes($a, $b));
    }

    public function testDiffInSeconds(): void
    {
        $strategy = new CarbonChronoStrategy();
        $a = new DateTimeImmutable('2026-05-27 12:00:00');
        $b = new DateTimeImmutable('2026-05-27 12:00:45');

        $this->assertSame(45, $strategy->diffInSeconds($a, $b));
    }

    public function testParseFlexibleString(): void
    {
        $result = (new CarbonChronoStrategy())->parse('2026-05-27 12:00:00');

        $this->assertSame('2026-05-27 12:00:00', $result->format('Y-m-d H:i:s'));
    }

    public function testParseRelativeString(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');

        $result = (new CarbonChronoStrategy())->parse('next monday');

        // 2026-06-01 is the Monday after 2026-05-27 (a Wednesday).
        $this->assertSame('2026-06-01', $result->format('Y-m-d'));
    }

    public function testParseFormatStrict(): void
    {
        $result = (new CarbonChronoStrategy())->parseFormat('27/05/2026', 'd/m/Y');

        $this->assertSame('2026-05-27', $result->format('Y-m-d'));
    }

    public function testParseFormatThrowsOnBadInput(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new CarbonChronoStrategy())->parseFormat('nonsense', 'd/m/Y');
    }

    public function testFormatDelegatesToNative(): void
    {
        $instant = new DateTimeImmutable('2026-05-27 12:00:00');

        $this->assertSame('27 May 2026', (new CarbonChronoStrategy())->format($instant, 'd M Y'));
    }

    public function testFormatLocalizedUsesInjectedLocale(): void
    {
        $strategy = new CarbonChronoStrategy(null, 'fr');
        $instant = new DateTimeImmutable('2026-05-27');

        $result = $strategy->formatLocalized($instant, 'F');

        // French month name for May is "mai".
        $this->assertSame('mai', $result);
    }

    public function testRelativeForPastUsesAgoIdiom(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');
        $strategy = new CarbonChronoStrategy();

        $result = $strategy->relative(new DateTimeImmutable('2026-05-27 11:00:00'));

        $this->assertStringContainsString('ago', $result);
    }

    public function testRelativeForFutureUsesFromNowIdiom(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');
        $strategy = new CarbonChronoStrategy();

        $result = $strategy->relative(new DateTimeImmutable('2026-05-27 13:00:00'));

        $this->assertStringContainsString('from now', $result);
    }

    public function testRelativeHonorsInjectedLocale(): void
    {
        CarbonImmutable::setTestNow('2026-05-27 12:00:00');
        $strategy = new CarbonChronoStrategy(null, 'fr');

        $result = $strategy->relative(new DateTimeImmutable('2026-05-27 11:00:00'));

        // French phrase for "ago" is "il y a".
        $this->assertStringContainsString('il y a', $result);
    }
}

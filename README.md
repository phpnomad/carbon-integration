# PHPNomad Carbon Integration

Carbon-backed implementation of the [`phpnomad/chrono`](https://github.com/phpnomad/chrono) catalog. Ships one concrete class, `CarbonChronoStrategy`, that fulfills every non-model chrono interface against [`nesbot/carbon`](https://github.com/briannesbitt/Carbon).

## Requirements

PHP 8.2 or newer, `phpnomad/chrono ^1.0`, `nesbot/carbon ^2.72 || ^3.0`.

## Installation

```bash
composer require phpnomad/carbon-integration
```

The package's `Initializer` registers `CarbonChronoStrategy` against the full chrono catalog. Apps using PHPNomad's loader pick this up automatically.

## What gets bound

A single `CarbonChronoStrategy` instance fulfills all 28 non-model chrono interfaces:

- `ClockStrategy`, `HasTimezone`
- `CanCheckIfPast`, `CanCheckIfFuture`, `CanCheckIfWeekend`, `CanCheckIfWeekday`
- `CanCheckSameDay`, `CanCheckSameMonth`, `CanCheckSameYear`, `CanCheckBetween`
- `CanApplyModifier`, `CanAddInterval`, `CanSubtractInterval`
- `CanGetStartOfDay`, `CanGetEndOfDay`, `CanGetStartOfMonth`, `CanGetEndOfMonth`, `CanGetStartOfYear`, `CanGetEndOfYear`
- `CanGetDifference`, `CanGetDifferenceInDays`, `CanGetDifferenceInHours`, `CanGetDifferenceInMinutes`, `CanGetDifferenceInSeconds`
- `CanParseDate`, `CanParseDateWithFormat`
- `CanFormatDate`, `CanFormatLocalizedDate`, `CanFormatRelativeTime`

The model-side interfaces (`HasCreatedDate`, `HasModifiedDate`) are not implemented here — they are contracts for domain models, not platform capabilities.

## Configuration

`CarbonChronoStrategy` accepts an optional timezone and locale via its constructor:

```php
use DateTimeZone;
use PHPNomad\Carbon\Integration\Strategies\CarbonChronoStrategy;

$strategy = new CarbonChronoStrategy(
    timezone: new DateTimeZone('America/Chicago'),
    locale: 'en'
);
```

- **Timezone** controls what `now()` returns and what `getTimezone()` reports. If omitted, `now()` uses PHP's default and `getTimezone()` returns `date_default_timezone_get()`.
- **Locale** controls `formatLocalized()` and `relative()`. If omitted, English is used. Carbon supports 281 locales.

## Behavior notes

A few decisions worth knowing about:

- **`isBetween` is inclusive on both bounds**, matching Carbon's `between(true)` default.
- **`apply()` uses native `DateTimeImmutable::modify()`**, so month overflow follows PHP's default behavior (Jan 31 + "1 month" is March 3). For month-end-safe arithmetic, prefer `CanAddInterval` with an explicit `DateInterval` or use Carbon's `addMonthsNoOverflow` directly.
- **`parseFormat()` throws `InvalidArgumentException`** when the input cannot be parsed against the supplied format.
- **`diffIn*` methods are signed.** `diffInDays($a, $b)` returns positive when `$b` is after `$a` and negative otherwise. Fractional results from Carbon 3 are truncated to integers.
- **Carbon's static `setTestNow()` is honored** by `now()` and therefore by every predicate that consults it, which makes the whole strategy deterministic in tests.

## Testing in your own app

Because `now()` delegates to `CarbonImmutable::now()`, Carbon's standard test helper works without any chrono-specific machinery:

```php
use Carbon\CarbonImmutable;

CarbonImmutable::setTestNow('2026-05-27 12:00:00');
// ... exercise code that uses CarbonChronoStrategy
CarbonImmutable::setTestNow(); // clear
```

For PSR-20-style fixed clocks, bind `Lcobucci\Clock\FrozenClock` (or any PSR-20 implementation) to `ClockStrategy` in your DI container instead — it will replace just the clock binding while leaving the rest of the Carbon-backed cluster intact.

## License

[MIT](LICENSE.txt)

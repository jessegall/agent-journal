<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Domain\Problems\Enums\ProblemSection;
use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * What the console asks of one collapsed group: Cleared, Fixed for you split into Today and Earlier fixes by the
 * browser's time zone and the local day it pinned, or Ignored, with the page; an unknown zone counts as UTC.
 *
 * @deprecated
 */
final class ProblemHistoryView extends Dto
{
    private const int ZONE_MAXIMUM = 64;

    private const string DAY_FORMAT = 'Y-m-d';

    public function __construct(
        public readonly ProblemSection $section,
        public readonly bool $isOlder,
        public readonly DateTimeZone $zone,
        public readonly CarbonImmutable $day,
        public readonly ProblemPage $page,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $section = self::sectionOf($request);
        $isOlder = $section === ProblemSection::Fixed && $request->boolean('historyOlder');
        $zone = self::zoneOf($request);
        $day = self::dayOf($request, $zone);
        $list = $section->value.($isOlder ? ':older:' : ':today:').$day->format(self::DAY_FORMAT);

        $page = ProblemPage::fromCursor($list, $request->string('historyCursor')->toString(), $viewer);

        return new self(
            $section,
            $isOlder,
            $zone,
            $day,
            $page,
        );
    }

    /**
     * The start of the pinned day in the browser's zone, the line between Today and Earlier fixes.
     */
    public function startOfDay(): CarbonImmutable
    {
        return $this->day->startOfDay()->utc();
    }

    private static function sectionOf(Request $request): ProblemSection
    {
        $section = ProblemSection::tryFrom($request->string('historySection')->toString());

        if (self::showsOpenProblems($section)) {
            return ProblemSection::Cleared;
        }

        return $section;
    }

    /**
     * The local day the browser pinned when it opened the group: today in its zone unless it named yesterday or
     * tomorrow, so a group read across midnight keeps one partition and anything else counts as today.
     */
    private static function dayOf(Request $request, DateTimeZone $zone): CarbonImmutable
    {
        $today = CarbonImmutable::now($zone)->startOfDay();
        $named = $request->string('historyDay')->toString();

        if (! self::isCalendarDay($named)) {
            return $today;
        }

        $day = CarbonImmutable::parse($named, $zone)->startOfDay();

        return abs($day->diffInDays($today)) <= 1 ? $day : $today;
    }

    /**
     * Whether the text is a real day written as year-month-day, so a day like 2026-02-31 is refused.
     */
    private static function isCalendarDay(string $named): bool
    {
        $parsed = DateTimeImmutable::createFromFormat('!'.self::DAY_FORMAT, $named);

        return $parsed !== false && $parsed->format(self::DAY_FORMAT) === $named;
    }

    private static function zoneOf(Request $request): DateTimeZone
    {
        $zoneName = $request->string('historyZone')->limit(self::ZONE_MAXIMUM, '')->toString();
        $isKnownZone = in_array($zoneName, DateTimeZone::listIdentifiers(), true);

        return new DateTimeZone($isKnownZone ? $zoneName : 'UTC');
    }

    /** @phpstan-assert-if-false !=null $section */
    private static function showsOpenProblems(ProblemSection|null $section = null): bool
    {
        return $section === null || $section === ProblemSection::Open;
    }
}

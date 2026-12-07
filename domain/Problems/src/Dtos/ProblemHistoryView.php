<?php

declare(strict_types=1);

namespace Domain\Problems\Dtos;

use App\Actors\ActorReference;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Domain\Problems\Enums\ProblemSection;
use Illuminate\Http\Request;
use Spatie\LaravelData\Dto;

/**
 * What the console asks of one collapsed group: Cleared, Fixed for you split into Today and Earlier fixes by the
 * browser's time zone, or Ignored, with the page; an unknown zone counts as UTC.
 */
final class ProblemHistoryView extends Dto
{
    private const int ZONE_MAXIMUM = 64;

    public function __construct(
        public readonly ProblemSection $section,
        public readonly bool $isOlder,
        public readonly DateTimeZone $zone,
        public readonly ProblemPage $page,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $section = self::sectionOf($request);
        $isOlder = $section === ProblemSection::Fixed && $request->boolean('historyOlder');
        $zone = self::zoneOf($request);
        $list = $section->value.($isOlder ? ':older' : ':today');

        $page = ProblemPage::fromCursor($list, $request->string('historyCursor')->toString(), $viewer);

        return new self(
            $section,
            $isOlder,
            $zone,
            $page,
        );
    }

    /**
     * The start of today in the browser's zone, the line between Today and Earlier fixes.
     */
    public function startOfToday(CarbonImmutable $now): CarbonImmutable
    {
        return $now->setTimezone($this->zone)->startOfDay()->utc();
    }

    private static function sectionOf(Request $request): ProblemSection
    {
        $section = ProblemSection::tryFrom($request->string('historySection')->toString());

        if (self::showsOpenProblems($section)) {
            return ProblemSection::Cleared;
        }

        return $section;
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

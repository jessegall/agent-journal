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
 * browser's time zone, or Ignored, with the page and the read key; an unknown zone counts as UTC.
 */
final class ProblemHistoryView extends Dto
{
    private const int READ_KEY_MAXIMUM = 64;

    private const int ZONE_MAXIMUM = 64;

    public function __construct(
        public readonly ProblemSection $section,
        public readonly bool $isOlder,
        public readonly DateTimeZone $zone,
        public readonly ProblemPage $page,
        public readonly string $readKey,
    ) {}

    public static function fromRequest(Request $request, ActorReference $viewer): self
    {
        $section = self::sectionOf($request);
        $isOlder = $section === ProblemSection::Fixed && $request->boolean('historyOlder');
        $zone = self::zoneOf($request);
        $list = $section->value.($isOlder ? ':older' : ':today');

        $page = ProblemPage::fromCursor($list, $request->string('historyCursor')->toString(), $viewer);
        $readKey = $request->string('historyReadKey')->limit(self::READ_KEY_MAXIMUM, '')->toString();

        return new self(
            $section,
            $isOlder,
            $zone,
            $page,
            $readKey,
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

        if ($section === null || $section === ProblemSection::Open) {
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
}

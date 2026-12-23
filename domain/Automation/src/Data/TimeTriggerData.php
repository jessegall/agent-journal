<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Enums\RepeatKind;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * One time on the clock of a time zone, as its maker chose it, and how it comes back.
 */
final class TimeTriggerData extends JournalData
{
    /**
     * A time as a form writes it, without its zone.
     */
    private const string LOCAL_FORMAT = 'Y-m-d\TH:i';

    /**
     * @param  string  $localTime  the time, or the first one of a repeat
     * @param  string  $timezone
     * @param  RepeatData  $repeat
     */
    public function __construct(
        #[DateFormat(self::LOCAL_FORMAT)]
        public readonly string $localTime,
        #[Rule('timezone:all_with_bc')]
        public readonly string $timezone,
        public readonly RepeatData $repeat = new RepeatData(),
    ) {}

    /**
     * The moment the time stands for. One the clock skips, as summer time starts, is as much later as the clock moves;
     * of one the clock shows twice it is the first.
     */
    public function moment(): CarbonImmutable
    {
        return $this->momentOf($this->localTime);
    }

    /**
     * Whether the time comes back after the first one.
     */
    public function isRepeating(): bool
    {
        return $this->repeat->kind->isNot(RepeatKind::Once);
    }

    /**
     * Whether the clock of the zone ever shows the time: it skips an hour when summer time starts.
     */
    public function isOnClock(): bool
    {
        return $this->localTimeOf($this->moment()) === $this->localTime;
    }

    /**
     * The day of the time, written as 2027-02-01.
     */
    public function day(): string
    {
        return substr($this->localTime, 0, 10);
    }

    /**
     * The day the zone has at the moment, written as 2027-02-01.
     */
    public function dayOf(CarbonInterface $moment): string
    {
        return $moment->toImmutable()->setTimezone($this->timezone)->toDateString();
    }

    /**
     * The moment of the same time on the clock on another day.
     */
    public function onDay(string $day): CarbonImmutable
    {
        return $this->momentOf($day.substr($this->localTime, 10));
    }

    /**
     * Whether the clock shows another time at the moment than the one that was chosen. A repeat by hours holds to no
     * time on the clock.
     */
    public function isMovedAt(CarbonInterface $moment): bool
    {
        return $this->repeat->kind->isNot(RepeatKind::Hours)
            && substr($this->localTimeOf($moment), 10) !== substr($this->localTime, 10);
    }

    /**
     * Whether the other trigger stands for the same times and does the same with those that were missed.
     */
    public function isSameAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * The moment the clock of the zone shows the time, the first one of a time it shows twice.
     */
    private function momentOf(string $localTime): CarbonImmutable
    {
        $moment = CarbonImmutable::parse($localTime, $this->timezone);
        $offsetBefore = $moment->subDay()->getOffset();
        $first = CarbonImmutable::parse($localTime, 'UTC')->subSeconds($offsetBefore);

        return $this->localTimeOf($first) === $localTime ? $first : $moment->utc();
    }

    /**
     * What the clock of the zone shows at the moment.
     */
    private function localTimeOf(CarbonInterface $moment): string
    {
        return $moment->toImmutable()->setTimezone($this->timezone)->format(self::LOCAL_FORMAT);
    }
}

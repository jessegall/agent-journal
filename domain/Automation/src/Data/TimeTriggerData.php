<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Enums\RepeatType;
use Domain\Automation\Enums\TriggerType;
use Illuminate\Support\Str;
use Override;
use Spatie\LaravelData\Attributes\Validation\DateFormat;
use Spatie\LaravelData\Attributes\Validation\Rule;

/**
 * One time on the clock of a time zone, as its maker chose it, and how it comes back.
 */
final class TimeTriggerData extends TriggerData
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
    ) {
        parent::__construct(TriggerType::Time);
    }

    /**
     * The moment as the clock of the zone shows it.
     */
    public static function at(CarbonImmutable $moment, string $timezone): self
    {
        $localTime = $moment->setTimezone($timezone)->format(self::LOCAL_FORMAT);

        return new self($localTime, $timezone);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function time(): Option
    {
        return new Some($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listLabel(array $names, array $events = []): string
    {
        if (! $this->isRepeating()) {
            return $this->moment()
                ->setTimezone($this->timezone)
                ->isoFormat(__('automation.time_trigger.list_label.iso_format'));
        }

        $frequency = $this->repeatLabel();

        if ($this->repeat->type->isInterval()) {
            return $frequency;
        }

        return __('automation.page.repeating', [
            'frequency' => $frequency,
            'time' => substr($this->localTime, 11),
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pageLabel(array $names, array $events): string
    {
        $city = Str::of($this->timezone)->afterLast('/')->replace('_', ' ')->toString();
        $parts = [$this->listLabel($names, $events), $city];

        foreach ($this->repeat->until as $until) {
            $parts[] = __('automation.page.until', [
                'day' => CarbonImmutable::parse($until)->isoFormat(__('automation.time_trigger.page_label.day.iso_format')),
            ]);
        }

        return implode(' · ', $parts);
    }

    /**
     * The frequency, including the hours, minutes or weekdays chosen in the definition.
     */
    private function repeatLabel(): string
    {
        return match ($this->repeat->type) {
            RepeatType::Hours => trans_choice('automation.frontend.repeat.every_hours', $this->repeat->hours),
            RepeatType::Minutes => trans_choice('automation.frontend.repeat.every_minutes', $this->repeat->minutes),
            RepeatType::ChosenDays => $this->chosenDaysLabel(),
            default => __("automation.frontend.repeat.type.{$this->repeat->type->value}"),
        };
    }

    /**
     * The weekday names of the chosen days.
     */
    private function chosenDaysLabel(): string
    {
        $monday = $this->moment()->startOfWeek(CarbonInterface::MONDAY);
        $format = count($this->repeat->days) === 1 ? 'dddd' : 'ddd';

        $days = array_map(
            static fn (int $day): string => $monday->addDays($day - 1)->isoFormat($format),
            $this->repeat->days,
        );

        return trans_choice('automation.page.on_days', count($days), ['days' => implode(', ', $days)]);
    }

    /**
     * The moment the time stands for. One the clock skips, as summer time starts, is as much later as the clock moves;
     * of one the clock shows twice it is the first.
     */
    public function moment(): CarbonImmutable
    {
        return $this->timeOf($this->localTime);
    }

    /**
     * Whether the time comes back after the first one.
     */
    public function isRepeating(): bool
    {
        return $this->repeat->type->isNot(RepeatType::Once);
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
     * The day the zone has at the time, written as 2027-02-01.
     */
    public function dayOf(CarbonInterface $time): string
    {
        return $time->toImmutable()->setTimezone($this->timezone)->toDateString();
    }

    /**
     * The same time on the clock on another day.
     */
    public function onDay(string $day): CarbonImmutable
    {
        return $this->timeOf($day.substr($this->localTime, 10));
    }

    /**
     * Whether the clock shows another time then than the one that was chosen. A repeat by hours or minutes holds
     * to no time on the clock.
     */
    public function isMovedAt(CarbonInterface $time): bool
    {
        return ! $this->repeat->type->isInterval()
            && substr($this->localTimeOf($time), 10) !== substr($this->localTime, 10);
    }

    /**
     * Whether the other trigger stands for the same times and does the same with those that were missed.
     */
    public function isSameAs(self $other): bool
    {
        return $this->toArray() === $other->toArray();
    }

    /**
     * When the clock of the zone shows the local time, the first one of a time it shows twice.
     */
    private function timeOf(string $localTime): CarbonImmutable
    {
        $time = CarbonImmutable::parse($localTime, $this->timezone);
        $offsetBefore = $time->subDay()->getOffset();
        $first = CarbonImmutable::parse($localTime, 'UTC')->subSeconds($offsetBefore);

        if ($this->localTimeOf($first) === $localTime) {
            return $first;
        }

        return $time->utc();
    }

    /**
     * What the clock of the zone shows at the time.
     */
    private function localTimeOf(CarbonInterface $time): string
    {
        return $time->toImmutable()->setTimezone($this->timezone)->format(self::LOCAL_FORMAT);
    }
}

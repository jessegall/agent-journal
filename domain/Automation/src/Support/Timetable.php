<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\RepeatKind;
use Generator;

/**
 * Every time a trigger stands for, in order: the one it names and those it comes back at. A time on days keeps its
 * place on the clock, also when the clock changes; a day a month does not have is passed over.
 */
final readonly class Timetable
{
    public function __construct(private TimeTriggerData $trigger) {}

    /**
     * The first time after the moment; none once the last one is over.
     *
     * @param  CarbonInterface  $moment
     * @return Option<CarbonImmutable>
     */
    public function firstAfter(CarbonInterface $moment): Option
    {
        foreach ($this->after($moment) as $time) {
            return new Some($time);
        }

        return None::create();
    }

    /**
     * The next times after the moment, at most as many as asked for.
     *
     * @param  CarbonInterface  $moment
     * @param  int  $count
     * @return list<CarbonImmutable>
     */
    public function nextAfter(CarbonInterface $moment, int $count): array
    {
        $times = [];

        foreach ($this->after($moment) as $time) {
            $times[] = $time;

            if (count($times) === $count) {
                break;
            }
        }

        return $times;
    }

    /**
     * The times from the first moment up to and including the last one.
     *
     * @param  CarbonImmutable  $first
     * @param  CarbonInterface  $last
     * @return list<CarbonImmutable>
     */
    public function between(CarbonImmutable $first, CarbonInterface $last): array
    {
        $times = [];

        foreach ($this->after($first->subSecond()) as $time) {
            if ($time->isAfter($last)) {
                break;
            }

            $times[] = $time;
        }

        return $times;
    }

    /**
     * Every time after the moment, without an end while the repeat has none.
     *
     * @param  CarbonInterface  $moment
     * @return Generator<int, CarbonImmutable>
     */
    private function after(CarbonInterface $moment): Generator
    {
        foreach ($this->candidatesFrom($moment) as $time) {
            if ($this->isOver($time)) {
                return;
            }

            if ($time->isAfter($moment)) {
                yield $time;
            }
        }
    }

    /**
     * The times that may lie after the moment, the first of them on its day or a little before it.
     *
     * @param  CarbonInterface  $moment
     * @return iterable<int, CarbonImmutable>
     */
    private function candidatesFrom(CarbonInterface $moment): iterable
    {
        return match ($this->trigger->repeat->kind) {
            RepeatKind::Once => [$this->trigger->moment()],
            RepeatKind::Hours => $this->hoursFrom($moment),
            default => $this->daysFrom($moment),
        };
    }

    /**
     * The first time and each one so many hours later, from the last one that is not after the moment.
     *
     * @param  CarbonInterface  $moment
     * @return Generator<int, CarbonImmutable>
     */
    private function hoursFrom(CarbonInterface $moment): Generator
    {
        $hours = $this->trigger->repeat->hours;
        $first = $this->trigger->moment();
        $passed = intdiv(max(0, $moment->getTimestamp() - $first->getTimestamp()), $hours * 3600);

        while (true) {
            yield $first->addHours($passed * $hours);

            $passed++;
        }
    }

    /**
     * The time of the trigger on each day of the repeat, from the day of the moment on and never before the first day;
     * none for chosen days of which none is chosen.
     *
     * @param  CarbonInterface  $moment
     * @return Generator<int, CarbonImmutable>
     */
    private function daysFrom(CarbonInterface $moment): Generator
    {
        $firstDay = CarbonImmutable::parse($this->trigger->day(), 'UTC');
        $dayOfMoment = CarbonImmutable::parse($this->trigger->dayOf($moment), 'UTC');
        $day = $firstDay->max($dayOfMoment);
        $comesBack = $this->trigger->repeat->kind->isNot(RepeatKind::ChosenDays) || $this->trigger->repeat->days !== [];

        while ($comesBack) {
            if ($this->isOn($day)) {
                yield $this->trigger->onDay($day->toDateString());
            }

            $day = $day->addDay();
        }
    }

    /**
     * Whether the repeat comes back on the day.
     */
    private function isOn(CarbonImmutable $day): bool
    {
        return match ($this->trigger->repeat->kind) {
            RepeatKind::Weekdays => $day->isWeekday(),
            RepeatKind::ChosenDays => in_array($day->dayOfWeekIso, $this->trigger->repeat->days, true),
            RepeatKind::EveryMonth => str_ends_with($this->trigger->day(), $day->format('-d')),
            default => true,
        };
    }

    /**
     * Whether the time lies after the last day of the repeat.
     */
    private function isOver(CarbonImmutable $time): bool
    {
        return $this->trigger->repeat->until
            ->filter(fn (string $until): bool => $this->trigger->dayOf($time) > $until)
            ->isDefined();
    }
}

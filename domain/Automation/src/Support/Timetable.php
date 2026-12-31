<?php

declare(strict_types=1);

namespace Domain\Automation\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Automation\Data\TimeTriggerData;
use Domain\Automation\Enums\RepeatType;
use Generator;

/**
 * Every time a trigger stands for, in order: the one it names and those it comes back at. A time on days keeps its
 * place on the clock, also when the clock changes; a day a month does not have is passed over.
 */
final readonly class Timetable
{
    public function __construct(private TimeTriggerData $trigger) {}

    /**
     * The first time after the start; none once the last one is over.
     *
     * @param  CarbonInterface  $start
     * @return Option<CarbonImmutable>
     */
    public function firstAfter(CarbonInterface $start): Option
    {
        foreach ($this->after($start) as $time) {
            return new Some($time);
        }

        return None::create();
    }

    /**
     * The next times after the start, at most so many.
     *
     * @param  CarbonInterface  $start
     * @param  int  $count
     * @return list<CarbonImmutable>
     */
    public function nextAfter(CarbonInterface $start, int $count): array
    {
        $times = [];

        foreach ($this->after($start) as $time) {
            $times[] = $time;

            if (count($times) === $count) {
                break;
            }
        }

        return $times;
    }

    /**
     * The times from the first up to and including the last.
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
     * Every time after the start, without an end while the repeat has none.
     *
     * @param  CarbonInterface  $start
     * @return Generator<int, CarbonImmutable>
     */
    private function after(CarbonInterface $start): Generator
    {
        foreach ($this->candidatesFrom($start) as $time) {
            if ($this->isOver($time)) {
                return;
            }

            if ($time->isAfter($start)) {
                yield $time;
            }
        }
    }

    /**
     * The times that may lie after the start, the first of them on its day or a little before it.
     *
     * @param  CarbonInterface  $start
     * @return iterable<int, CarbonImmutable>
     */
    private function candidatesFrom(CarbonInterface $start): iterable
    {
        return match ($this->trigger->repeat->type) {
            RepeatType::Once => [$this->trigger->moment()],
            RepeatType::Hours, RepeatType::Minutes => $this->intervalsFrom($start),
            default => $this->daysFrom($start),
        };
    }

    /**
     * The first time and each one so many hours or minutes later, from the last one that is not after the start.
     *
     * @param  CarbonInterface  $start
     * @return Generator<int, CarbonImmutable>
     */
    private function intervalsFrom(CarbonInterface $start): Generator
    {
        $seconds = $this->trigger->repeat->secondsBetween();
        $first = $this->trigger->moment();
        $passed = intdiv(max(0, $start->getTimestamp() - $first->getTimestamp()), $seconds);

        while (true) {
            yield $first->addSeconds($passed * $seconds);

            $passed++;
        }
    }

    /**
     * The time of the trigger on each day of the repeat, from the day of the start on and never before the first day;
     * none for chosen days of which none is chosen.
     *
     * @param  CarbonInterface  $start
     * @return Generator<int, CarbonImmutable>
     */
    private function daysFrom(CarbonInterface $start): Generator
    {
        $firstDay = CarbonImmutable::parse($this->trigger->day(), 'UTC');
        $startDay = CarbonImmutable::parse($this->trigger->dayOf($start), 'UTC');
        $day = $firstDay->max($startDay);
        $repeat = $this->trigger->repeat;
        $comesBack = $repeat->type->isNot(RepeatType::ChosenDays) || $repeat->days !== [];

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
        $repeat = $this->trigger->repeat;

        return match ($repeat->type) {
            RepeatType::Weekdays => $day->isWeekday(),
            RepeatType::ChosenDays => in_array($day->dayOfWeekIso, $repeat->days, true),
            RepeatType::EveryMonth => str_ends_with($this->trigger->day(), $day->format('-d')),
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

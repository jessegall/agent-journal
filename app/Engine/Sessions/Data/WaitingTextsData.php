<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * Which texts of a run that stand in no message yet stay to be written, and which wait for what the agent does next, as a
 * reply takes the place of those. Every time is text in one form, so the earlier one sorts first.
 */
final class WaitingTextsData extends JournalData
{
    /**
     * @param  array<string, string>  $reported  the texts the driver reported with a tool, by its id of each
     * @param  list<string>  $staying
     * @param  Option<string>  $stayingSince  when the first staying text was written; none when unknown
     * @param  list<string>  $waiting
     * @param  Option<string>  $waitingSince  when the first waiting text was written
     * @param  Option<string>  $workedAt  when the agent last used a tool that is not the journal's
     * @param  Option<string>  $workedBeforeReply  when it last did so before its last reply; none when it did not
     * @param  Option<string>  $repliedAt  when it last sent a reply
     * @param  Option<string>  $stoppedAt  when the turn the run ends with was stopped
     */
    public function __construct(
        public readonly array $reported = [],
        public readonly array $staying = [],
        public readonly Option $stayingSince = new None(),
        public readonly array $waiting = [],
        public readonly Option $waitingSince = new None(),
        public readonly Option $workedAt = new None(),
        public readonly Option $workedBeforeReply = new None(),
        public readonly Option $repliedAt = new None(),
        public readonly Option $stoppedAt = new None(),
    ) {}

    /**
     * The same with the texts the driver reports now.
     *
     * @param  array<string, string>  $reported
     * @return self
     */
    public function withReported(array $reported): self
    {
        return clone ($this, ['reported' => [...$this->reported, ...$reported]]);
    }

    /**
     * The same with the moment the turn was stopped: a text that comes in later was written before it.
     */
    public function withStop(string $stoppedAt): self
    {
        return clone ($this, ['stoppedAt' => new Some($stoppedAt)]);
    }

    /**
     * Once the agent requests its next tool.
     *
     * @param  bool  $isWork  whether the tool is not one of the journal's own
     * @param  list<string>  $texts  what stands in no message yet
     * @param  Option<string>  $writtenAt  when the first of them was written; none when unknown
     * @param  string  $now
     * @return self
     */
    public function afterTool(bool $isWork, array $texts, Option $writtenAt, string $now): self
    {
        if ($isWork) {
            return $this->afterWork($texts, $writtenAt, $now);
        }

        return $this->afterJournalTool($texts, $writtenAt, $now);
    }

    /**
     * Once the agent goes on with work: every text stays.
     *
     * @param  list<string>  $texts  what stands in no message yet
     * @param  Option<string>  $writtenAt  when the first of them was written; none when unknown
     * @param  string  $now
     * @return self
     */
    private function afterWork(array $texts, Option $writtenAt, string $now): self
    {
        $open = $this->openOf($texts);
        $since = $this->hasWaitedWith($open) ? $this->waitingSince : $writtenAt;

        return clone ($this->withStaying($open, $since), [
            'waiting' => [],
            'waitingSince' => new None(),
            'workedAt' => new Some($now),
        ]);
    }

    /**
     * Once the agent uses a tool of the journal: the newest texts wait. Those that waited before them stay, as the agent
     * wrote on after them instead of a reply.
     *
     * @param  list<string>  $texts  what stands in no message yet
     * @param  Option<string>  $writtenAt  when the first of them was written; none when unknown
     * @param  string  $now
     * @return self
     */
    private function afterJournalTool(array $texts, Option $writtenAt, string $now): self
    {
        $open = $this->openOf($texts);
        $new = self::without($open, $this->waiting);

        if ($new === []) {
            return $this;
        }

        $before = array_values(array_diff($open, $new));

        return clone ($this->withStaying($before, $this->waitingSince), [
            'waiting' => $new,
            'waitingSince' => new Some($writtenAt->getOrElse($now)),
        ]);
    }

    /**
     * Once the agent sent a reply: nothing waits, and a text it wrote between its last work and now that comes in later
     * belongs to the reply.
     */
    public function afterReply(string $now): self
    {
        return clone ($this, [
            'waiting' => [],
            'waitingSince' => new None(),
            'workedBeforeReply' => $this->workedAt,
            'repliedAt' => new Some($now),
        ]);
    }

    /**
     * Once the agent sent its report to another agent: every text it wrote until now that comes in later belongs to the
     * report, also one from before other work.
     */
    public function afterReport(string $now): self
    {
        return clone ($this->afterReply($now), ['workedBeforeReply' => new None()]);
    }

    /**
     * Once the texts stand in a message.
     *
     * @param  list<string>  $texts
     * @return self
     */
    public function afterWrite(array $texts): self
    {
        $staying = self::without($this->staying, $texts);
        $waiting = self::without($this->waiting, $texts);

        return clone ($this, [
            'staying' => $staying,
            'stayingSince' => $staying === [] ? new None() : $this->stayingSince,
            'waiting' => $waiting,
            'waitingSince' => $waiting === [] ? new None() : $this->waitingSince,
        ]);
    }

    /**
     * Once the turn ended: no text is left, and one that comes in later is still sorted by the times.
     */
    public function afterTurn(): self
    {
        return clone ($this, [
            'reported' => [],
            'staying' => [],
            'stayingSince' => new None(),
            'waiting' => [],
            'waitingSince' => new None(),
            'stoppedAt' => new None(),
        ]);
    }

    /**
     * The same with these texts among the staying ones.
     *
     * @param  list<string>  $texts
     * @param  Option<string>  $since
     * @return self
     */
    public function withStaying(array $texts, Option $since): self
    {
        if ($texts === []) {
            return $this;
        }

        return clone ($this, [
            'staying' => [...$this->staying, ...$texts],
            'stayingSince' => self::earliestOf($this->stayingSince, $since),
        ]);
    }

    /**
     * The given texts that stay to be written.
     *
     * @param  list<string>  $texts
     * @return list<string>
     */
    public function stayingOf(array $texts): array
    {
        $staying = array_diff($texts, $this->openOf($texts));

        return array_values($staying);
    }

    /**
     * The given texts a reply takes the place of.
     *
     * @param  list<string>  $texts
     * @return list<string>
     */
    public function openOf(array $texts): array
    {
        return self::without($texts, $this->staying);
    }

    /**
     * When the first text that stays or waits was written; none when unknown.
     *
     * @return Option<string>
     */
    public function since(): Option
    {
        return self::earliestOf($this->stayingSince, $this->waitingSince);
    }

    /**
     * Whether the agent sent a reply after that time without other work between.
     */
    public function isRepliedAfter(string $time): bool
    {
        $isBeforeReply = $this->repliedAt->filter(static fn (string $reply): bool => $time <= $reply)->isDefined();
        $isBeforeWork = $this->workedBeforeReply->filter(static fn (string $work): bool => $time <= $work)->isDefined();

        return $isBeforeReply && ! $isBeforeWork;
    }

    /**
     * Whether the agent went on with work after that time.
     */
    public function isWorkedAfter(string $time): bool
    {
        return $this->workedAt->filter(static fn (string $work): bool => $time <= $work)->isDefined();
    }

    /**
     * Whether one of the texts waited already.
     *
     * @param  list<string>  $texts
     * @return bool
     */
    private function hasWaitedWith(array $texts): bool
    {
        return self::without($texts, $this->waiting) !== $texts;
    }

    /**
     * The texts that are none of the known ones, also not as a shorter or a longer part of one: a text may be reported whole
     * and shown a line at a time.
     *
     * @param  list<string>  $texts
     * @param  list<string>  $known
     * @return list<string>
     */
    private static function without(array $texts, array $known): array
    {
        $found = array_filter($texts, self::isAmong(?, $known));
        $missing = array_diff($texts, $found);

        return array_values($missing);
    }

    /**
     * Whether one of the known texts starts with the text, or the text with it.
     *
     * @param  string  $text
     * @param  list<string>  $known
     * @return bool
     */
    private static function isAmong(string $text, array $known): bool
    {
        return array_any(
            $known,
            static fn (string $other): bool => str_starts_with($text, $other) || str_starts_with($other, $text),
        );
    }

    /**
     * The earlier of the two times; none when neither is known.
     *
     * @param  Option<string>  $first
     * @param  Option<string>  $second
     * @return Option<string>
     */
    private static function earliestOf(Option $first, Option $second): Option
    {
        $times = [...$first, ...$second];

        if ($times === []) {
            return new None();
        }

        return new Some(min($times));
    }
}

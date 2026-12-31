<?php

declare(strict_types=1);

namespace Domain\Tasks\Examples;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Enums\IconStatus;
use App\Http\Examples\ExampleId;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A made-up task of the example of the tasks page.
 */
final class ExampleTask extends JournalDto
{
    /**
     * @param  string  $key  of its texts and its address
     * @param  int  $number
     * @param  TaskStatus  $status
     * @param  Option<string>  $holder  the name of who has it; none for a task nobody has
     * @param  CarbonImmutable  $addedAt
     * @param  CarbonImmutable  $changedAt
     * @param  bool  $needsUser
     * @param  Option<int>  $waitsForNumber
     * @param  list<ExampleTaskLog>  $logs  the newest first
     */
    public function __construct(
        public readonly string $key,
        public readonly int $number,
        public readonly TaskStatus $status,
        public readonly Option $holder,
        public readonly CarbonImmutable $addedAt,
        public readonly CarbonImmutable $changedAt,
        public readonly bool $needsUser = false,
        public readonly Option $waitsForNumber = new None(),
        public readonly array $logs = [],
    ) {}

    /**
     * Its id, which no task of the journal can have.
     */
    public function id(): string
    {
        return ExampleId::of($this->key);
    }

    /**
     * Its title.
     */
    public function title(): string
    {
        return __("tasks.example.{$this->key}.title");
    }

    /**
     * What it asks for.
     */
    public function brief(): string
    {
        return __("tasks.example.{$this->key}.brief");
    }

    /**
     * What came of it, or why it was cancelled; none while it has not ended.
     *
     * @return Option<string>
     */
    public function outcome(): Option
    {
        return Option::when($this->status->hasOutcome(), fn (): string => __("tasks.example.{$this->key}.outcome"));
    }

    /**
     * What it waits for; none for a task that waits for nothing.
     *
     * @return Option<string>
     */
    public function waitLine(): Option
    {
        return $this->waitsForNumber->map(
            static fn (int $number): string => __('tasks.waits.task.line', ['number' => $number]),
        );
    }

    /**
     * The state its icon shows.
     */
    public function iconStatus(): IconStatus
    {
        if ($this->needsUser) {
            return IconStatus::Waiting;
        }

        if ($this->status->is(TaskStatus::Blocked)) {
            return IconStatus::Resting;
        }

        return $this->status->iconStatus();
    }
}

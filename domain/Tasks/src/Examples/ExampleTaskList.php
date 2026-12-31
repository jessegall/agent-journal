<?php

declare(strict_types=1);

namespace Domain\Tasks\Examples;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;

/**
 * The made-up tasks of a bakery with a web shop, with their days counted from today.
 */
final readonly class ExampleTaskList
{
    /**
     * The tasks in the order of their numbers, the newest first.
     *
     * @return list<ExampleTask>
     */
    public function all(): array
    {
        $olive = new Some(__('tasks.example.names.olive'));
        $pepper = new Some(__('tasks.example.names.pepper'));

        return [
            self::task('needs', 10, TaskStatus::Open, new Some(__('tasks.holder.me')), needsUser: true),
            self::task('sold-out', 9, TaskStatus::Started, $olive, logs: self::soldOutLogs()),
            self::task('sourdough', 8, TaskStatus::Open, $pepper),
            self::task('pick-up', 7, TaskStatus::Testing, $olive, logs: [
                new ExampleTaskLog('pick-up.log.ready', now()->toImmutable()->subHours(2)),
            ]),
            self::task('message', 6, TaskStatus::Blocked, $pepper, waitsForNumber: new Some(7)),
            self::task('prices', 5, TaskStatus::Open, new None()),
            self::task('phone', 4, TaskStatus::Completed, $olive),
            self::task('card', 3, TaskStatus::Completed, $pepper),
            self::task('hours', 2, TaskStatus::Completed, $olive),
            self::task('subscription', 1, TaskStatus::Cancelled, $pepper),
        ];
    }

    /**
     * The task with the key; none for a key no task has.
     *
     * @param  string  $key
     * @return Option<ExampleTask>
     */
    public function find(string $key): Option
    {
        return Option::fromValue(array_find($this->all(), static fn (ExampleTask $task): bool => $task->key === $key));
    }

    /**
     * The tasks in the status.
     *
     * @param  TaskStatus  $status
     * @return list<ExampleTask>
     */
    public function withStatus(TaskStatus $status): array
    {
        return array_values(array_filter(
            $this->all(),
            static fn (ExampleTask $task): bool => $task->status->is($status),
        ));
    }

    /**
     * The task, added longer ago the lower its number is.
     *
     * @param  string  $key
     * @param  int  $number
     * @param  TaskStatus  $status
     * @param  Option<string>  $holder
     * @param  bool  $needsUser
     * @param  Option<int>  $waitsForNumber
     * @param  list<ExampleTaskLog>  $logs
     * @return ExampleTask
     */
    private static function task(
        string $key,
        int $number,
        TaskStatus $status,
        Option $holder = new None(),
        bool $needsUser = false,
        Option $waitsForNumber = new None(),
        array $logs = [],
    ): ExampleTask {
        $addedAt = now()->toImmutable()->subDays(11 - $number)->setTime(9, 5 * $number);
        $changedAt = $logs === [] ? $addedAt->addMinutes(40) : $logs[0]->writtenAt;

        return new ExampleTask(
            $key,
            $number,
            $status,
            $holder,
            $addedAt,
            $changedAt,
            $needsUser,
            $waitsForNumber,
            $logs,
        );
    }

    /**
     * The log of the task that is worked on, the newest line first.
     *
     * @return list<ExampleTaskLog>
     */
    private static function soldOutLogs(): array
    {
        $now = CarbonImmutable::now();
        $writtenAt = $now->subDay()->setTime(16, 20);

        return [
            new ExampleTaskLog('sold-out.log.card', $now->subMinutes(4)),
            new ExampleTaskLog('sold-out.log.missing', $now->subMinutes(31), isImportant: true),
            new ExampleTaskLog('sold-out.log.till', $now->subMinutes(48)),
            new ExampleTaskLog('sold-out.log.read', $writtenAt),
        ];
    }
}

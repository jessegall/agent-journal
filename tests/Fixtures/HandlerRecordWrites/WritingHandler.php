<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerRecordWrites;

use Domain\Tasks\Models\Task;
use Generator;

/**
 * A handler that writes records itself in each way the scan finds, beside writes it may make.
 */
final readonly class WritingHandler
{
    public function bulkChange(): void
    {
        Task::query()->where('id', 'task')->update(['title' => 'Renamed']);
        Task::query()->where('id', 'old')->delete();
    }

    public function columnWrite(Task $task): void
    {
        $task->title = 'Renamed';
        $task->save();
    }

    public function compose(): Generator
    {
        $task = Task::create('Title');
        $title = yield new \stdClass();
        Task::create('After');
        Task::create($title);

        return $task;
    }
}

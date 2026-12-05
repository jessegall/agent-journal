<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Support;

use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Processes\Enums\Tone;
use Carbon\CarbonImmutable;
use Domain\Tasks\Models\Task;

/**
 * Home's view of the tasks: the blocked ones need the owner, and the week counts the tasks finished.
 */
final readonly class TasksHomeSource implements HomeSource
{
    private const int BLOCKED_SHOWN_LIMIT = 3;

    public function needs(): array
    {
        $blocked = Task::query()->blockedLongestFirst()->limit(self::BLOCKED_SHOWN_LIMIT)->get()->all();

        $tasks = array_values($blocked);

        return array_map($this->needOf(...), $tasks);
    }

    public function figures(): array
    {
        $weekStart = CarbonImmutable::now()->startOfWeek();
        $finished = Task::query()->finishedSince($weekStart)->count();

        return [new HomeFigureData((string) $finished, 'tasks closed')];
    }

    private function needOf(Task $task): HomeNeedData
    {
        $resource = $task->asResource();
        $reason = $resource->blockReason ?? 'no reason given';
        $address = route('tasks.task', ['task' => $resource->number], false);

        return new HomeNeedData(
            "Task {$resource->number} is blocked: {$resource->title}",
            "Blocked: {$reason}",
            'Open',
            $address,
            Tone::Warn,
        );
    }
}

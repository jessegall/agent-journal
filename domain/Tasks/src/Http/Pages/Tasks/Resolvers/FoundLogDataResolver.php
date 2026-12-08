<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Data\SelectedTaskLogData;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Resolvers\TaskResolver;
use Illuminate\Container\Attributes\Scoped;
use PhpOption\Option;

/**
 * @extends PageDataResolver<SelectedTaskLogData|null>
 */
#[Scoped]
final class FoundLogDataResolver extends PageDataResolver
{
    public function __construct(private readonly TaskRequest $request) {}

    protected function resolveValue(): SelectedTaskLogData|null
    {
        if (! $this->request->isAskingForEntry()) {
            return null;
        }

        $taskId = $this->request->targetId();
        $entryId = $this->request->entryId();
        $task = TaskResolver::one($taskId)->resolve();
        $entries = $task->getTaskLogEntries([$entryId]);
        $entry = Option::fromValue($entries->first());
        $line = $entry->map(self::streamEntryOf(...))->getOrElse(null);

        return SelectedTaskLogData::from(['entry' => $line]);
    }

    private static function streamEntryOf(TaskLogEntry $entry): TaskStreamEntryData
    {
        return TaskStreamEntryData::ofLine($entry->line);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Resolvers;

use App\Http\Pages\PageDataResolver;
use Domain\Tasks\Data\SelectedTaskLogData;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\TaskLogEntry;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<SelectedTaskLogData|null>
 */
#[Scoped]
final class FoundLogResolver extends PageDataResolver
{
    public function __construct(private readonly TaskRequest $request) {}

    protected function resolveValue(): SelectedTaskLogData|null
    {
        if (! $this->request->isAskingForEntry()) {
            return null;
        }

        $taskId = $this->request->targetId();
        $entryId = $this->request->entryId();
        $entry = TaskLogEntry::query()->ofTask($taskId)->whereKey($entryId)->option();
        $line = $entry->map(self::streamEntryOf(...))->getOrElse(null);

        return SelectedTaskLogData::from(['entry' => $line]);
    }

    private static function streamEntryOf(TaskLogEntry $entry): TaskStreamEntryData
    {
        return TaskStreamEntryData::ofLine($entry->line);
    }
}

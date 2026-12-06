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
final class SelectedTaskLogResolver extends PageDataResolver
{
    public function __construct(private readonly TaskRequest $request) {}

    protected function resolveValue(): SelectedTaskLogData|null
    {
        if (! $this->request->isAskingForEntry()) {
            return null;
        }

        $entry = TaskLogEntry::query()
            ->ofTask($this->request->targetId())
            ->whereKey($this->request->entryId())
            ->first();

        return SelectedTaskLogData::from([
            'entry' => $entry instanceof TaskLogEntry ? TaskStreamEntryData::ofLine($entry->line) : null,
        ]);
    }
}

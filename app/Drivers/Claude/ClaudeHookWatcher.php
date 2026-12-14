<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Drivers\HookPayload;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * The file watcher of Claude running on the user's own machine: the file an edit tool changed, read from the patch
 * its finished hook call answers with.
 */
final readonly class ClaudeHookWatcher implements FileWatcher
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changesOf(HookCall $call): array
    {
        $isFinishedEdit = $call->isOf(HookType::ToolFinished) && $call->toolType->is(ToolType::Write);

        if (! $isFinishedEdit) {
            return [];
        }

        return self::changesOfPayload(HookPayload::fromArray($call->payload));
    }

    /**
     * The file a finished edit tool's answer names, with the rows of its patch; none when it names no change.
     *
     * @param  HookPayload  $payload
     * @return list<FileChangeData>
     */
    private static function changesOfPayload(HookPayload $payload): array
    {
        $path = $payload->editedFilePath();
        $items = array_values(FileChangeEntryData::collect($payload->patchLines()));
        $isChange = $path !== '' && $items !== [];

        if (! $isChange) {
            return [];
        }

        $type = $payload->isCreatedFile() ? FileChangeType::Create : FileChangeType::Update;

        return [
            FileChangeData::ofEntries($path, $type, $items),
        ];
    }
}

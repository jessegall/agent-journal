<?php

declare(strict_types=1);

namespace App\Drivers\Claude;

use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Data\FileChangeData;
use App\Engine\Drivers\Data\FileChangeEntryData;
use App\Engine\Drivers\Enums\FileChangeType;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * The file watcher of Claude: the file an edit tool changed and the files a shell line changed, read from what the
 * finished hook call answers with.
 */
final readonly class ClaudeHookWatcher implements FileWatcher
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function changesOf(HookCall $call): array
    {
        if (! $call->isOf(HookType::ToolFinished)) {
            return [];
        }

        return match ($call->toolType) {
            ToolType::Write => self::changesOfEdit(ClaudeEdit::of($call->payload)),
            ToolType::Shell => ClaudeLineEdits::of($call->payload)->changes(),
            default => [],
        };
    }

    /**
     * The file a finished edit tool's answer names, with the rows of its patch; none when it names no change.
     *
     * @param  ClaudeEdit  $edit
     * @return list<FileChangeData>
     */
    private static function changesOfEdit(ClaudeEdit $edit): array
    {
        $items = array_values(FileChangeEntryData::collect($edit->patchLines()));

        if ($items === []) {
            return [];
        }

        $type = $edit->isCreatedFile() ? FileChangeType::Create : FileChangeType::Update;
        $changes = [];

        foreach ($edit->filePath() as $path) {
            $changes[] = FileChangeData::ofEntries($path, $type, $items);
        }

        return $changes;
    }
}

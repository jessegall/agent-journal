<?php

declare(strict_types=1);

namespace App\Drivers\Codex;

use App\Drivers\HookPayload;
use App\Engine\Drivers\Contracts\FileWatcher;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\States\Enums\HookType;
use Override;

/**
 * The file watcher of Codex: the files an apply_patch call changed, read from the patch text it was given, as Codex has
 * no hook for file changes. The hook script reports what a shell line changed (journal-file-report.sh).
 */
final readonly class CodexPatchWatcher implements FileWatcher
{
    #[Override]
    public function changesOf(HookCall $call): array
    {
        $isFinishedPatch = $call->isOf(HookType::ToolFinished) && $call->toolType->is(ToolType::Write);

        if (! $isFinishedPatch) {
            return [];
        }

        return CodexPatch::of(HookPayload::fromArray($call->payload))->changes();
    }
}

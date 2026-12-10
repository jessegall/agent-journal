<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StackPersistence;

use App\Deprecated\States\Concerns\ResolvesTargetStacks;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Support\Storage\FrameRecordList;
use App\Deprecated\States\Data\StackTarget;

/**
 * A writer that sets a stack row's frames column itself, which the stack persistence check refuses.
 */
final readonly class WritesFramesRaw
{
    use ResolvesTargetStacks;

    public function replace(StackTarget $target, FrameRecordList $frames): void
    {
        $record = self::lockedStackOf($target)->get();
        $record->frames = $frames;
    }
}

<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StackPersistence;

use App\States\Concerns\ResolvesTargetStacks;

use App\Agents\Models\AgentStackRecord;
use App\Support\Storage\FrameRecordList;
use App\Support\Ticks\TickingTypeList;
use App\States\Data\StackTarget;

/**
 * A new action that saves a stack's frames itself, around the shared path, which the stack persistence check refuses.
 */
final readonly class SavesFramesDirectly
{
    use ResolvesTargetStacks;

    public function save(StackTarget $target, FrameRecordList $frames, TickingTypeList $ticking): void
    {
        $record = self::lockedStackOf($target)->get();

        $record->saveFrames($frames, $ticking);
    }
}

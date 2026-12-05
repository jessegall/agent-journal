<?php

declare(strict_types=1);

namespace Tests\Fixtures\Hooks\StackPersistence;

use App\Agents\Models\AgentStackRecord;
use App\Support\Storage\FrameRecords;
use App\Support\Ticks\TickingTypes;
use App\States\Data\StackTarget;

/**
 * A new action that saves a stack's frames itself, around the shared path, which the stack persistence check refuses.
 */
final readonly class SavesFramesDirectly
{
    public function save(StackTarget $target, FrameRecords $frames, TickingTypes $ticking): void
    {
        $record = AgentStackRecord::findLockedFor($target);

        $record->saveFrames($frames, $ticking);
    }
}

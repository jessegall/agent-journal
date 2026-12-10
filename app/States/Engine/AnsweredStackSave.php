<?php

declare(strict_types=1);

namespace App\States\Engine;

use App\Agents\Models\AgentStackRecord;
use App\States\StateTypeCatalogue;
use App\Support\Storage\FrameRecordList;

/**
 * Saves the stack a hook's answer left, the record the engine already holds under the hook's lock.
 *
 * @deprecated
 */
final readonly class AnsweredStackSave
{
    public function __construct(private StateTypeCatalogue $types) {}

    public function save(AgentStackRecord $record, FrameRecordList $frames): void
    {
        $record->saveFrames($frames, $this->types->ticking());
    }
}

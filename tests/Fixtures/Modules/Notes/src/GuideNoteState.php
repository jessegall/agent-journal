<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\Stacks\AgentState;
use App\Stacks\Attributes\StateType;

/**
 * A guide a note listener puts on top of the stack: it decides nothing and leaves every hook to the states below.
 */
#[StateType('notes.guide', schemaVersion: 1)]
final class GuideNoteState extends AgentState
{
    public function isWaitingOnAgent(): bool
    {
        return false;
    }
}

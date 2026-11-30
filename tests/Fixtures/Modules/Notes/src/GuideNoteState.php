<?php

declare(strict_types=1);

namespace Tests\Fixtures\Modules\Notes;

use App\States\AgentState;
use App\States\Attributes\StateType;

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

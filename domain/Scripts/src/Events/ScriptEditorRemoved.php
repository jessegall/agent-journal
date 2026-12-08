<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\Event;
use Domain\Scripts\ScriptEntity;

/**
 * A script editor was removed: its binding is retired, and the agent that edited through it is no longer needed.
 */
final readonly class ScriptEditorRemoved implements Event, ScriptEntity
{
    use DefersUntilCommit;

    public function __construct(public string $bindingId, public string $agentId) {}
}

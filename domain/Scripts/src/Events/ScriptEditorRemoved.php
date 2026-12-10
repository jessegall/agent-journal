<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A script editor was removed: its binding is retired, and the agent that edited through it is no longer needed.
 *
 * @deprecated
 */
final readonly class ScriptEditorRemoved implements Event
{
    public function __construct(public string $bindingId, public string $agentId) {}
}

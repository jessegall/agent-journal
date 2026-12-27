<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Records\Attributes\PlacedIn;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * A run on a connected machine has changed its project copy or working state.
 */
#[PlacedIn(Inbox::class, 'inboxId')]
final readonly class MachineRunChanged implements TerminalChatEvent
{
    public function __construct(
        public string $terminalChatId,
        public string $agentActorId,
        public string $inboxId,
    ) {}
}

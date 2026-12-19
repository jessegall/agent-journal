<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A conversation that was started: the new agent's actor and the inbox it shares with the one who started it.
 */
final class StartedConversationData extends JournalData
{
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly InboxContract $inbox,
    ) {}
}

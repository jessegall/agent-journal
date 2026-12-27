<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A conversation that was started: the new agent's actor and the inbox it shares with the one who started it.
 */
final class StartedConversationData extends JournalData
{
    /**
     * @param  string  $agentActorId
     * @param  InboxContract  $inbox
     * @param  Option<string>  $placement
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly InboxContract $inbox,
        public readonly Option $placement = new None(),
    ) {}

    /**
     * A receipt with the reason this machine was chosen.
     */
    public function withPlacement(string $placement): self
    {
        return clone ($this, ['placement' => new Some($placement)]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A chat that was started: its new agent, and the inbox that agent shares with the one it was started for.
 */
final class StartedChatData extends JournalData
{
    /**
     * @param  string  $agentActorId
     * @param  InboxContract  $inbox
     * @param  Option<string>  $placement  why the agent went to its machine; none on the server of the journal
     * @param  Option<string>  $runId  the run the program of the agent reports to; none while it has none, and for a chat
     *                                 the same request started before
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentActorId,
        public readonly InboxContract $inbox,
        public readonly Option $placement = new None(),
        public readonly Option $runId = new None(),
    ) {}

    /**
     * The chat of a conversation that was just started.
     */
    public static function ofConversation(StartedConversationData $conversation): self
    {
        return new self(
            $conversation->agentActorId,
            $conversation->inbox,
            $conversation->placement,
            $conversation->runId,
        );
    }
}

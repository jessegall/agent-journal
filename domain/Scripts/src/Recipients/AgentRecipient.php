<?php

declare(strict_types=1);

namespace Domain\Scripts\Recipients;

use App\Engine\Actors\Attributes\ActorKey;
use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Scripts\Attributes\WithReplies;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Dto\ScriptNotice;
use Domain\Scripts\Events\ScriptTextSent;
use Illuminate\Contracts\Events\Dispatcher;
use Override;

/**
 * Sends an agent the text of a script: in the answer to its own hook call, or as a notice it reads at its next one.
 */
#[WithReplies]
#[ActorKey('Agent')]
final readonly class AgentRecipient implements ScriptRecipient
{
    public function __construct(private AgentsApi $agents, private Dispatcher $events) {}

    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->agents->exists(AgentFilters::forActors($actor->actorId()));
    }

    #[Override]
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void
    {
        $notice = new ScriptNotice($actorId, $delivery->occurrenceKey->get(), $text);

        $this->events->dispatch(new ScriptTextSent($notice->actorId(), $notice->source(), $notice->text()));
    }
}

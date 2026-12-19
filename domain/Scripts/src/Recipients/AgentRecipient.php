<?php

declare(strict_types=1);

namespace Domain\Scripts\Recipients;

use App\Engine\Actors\Contracts\Actor;
use Domain\Core\Agents\AgentActorType;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Scripts\Contracts\ScriptRecipient;
use Domain\Scripts\Data\ScriptDeliveryData;
use Domain\Scripts\Dto\ScriptNotice;
use Override;

/**
 * Sends an agent the text of a script: in the answer to its own hook call, or as a notice it reads at its next one.
 */
final readonly class AgentRecipient implements ScriptRecipient
{
    public function __construct(private AgentsApi $agents) {}

    #[Override]
    public static function key(): string
    {
        return AgentActorType::key();
    }

    #[Override]
    public function includes(Actor $actor): bool
    {
        return $this->agents->findMany(AgentFilters::forActors($actor->actorId()))->isNotEmpty();
    }

    #[Override]
    public function readsReplies(): bool
    {
        return true;
    }

    #[Override]
    public function send(string $actorId, ScriptDeliveryData $delivery, string $text): void
    {
        $this->agents->holdNotice(new ScriptNotice($actorId, $delivery->occurrenceKey->get(), $text));
    }
}

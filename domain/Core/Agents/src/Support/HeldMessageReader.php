<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Messages\ReplyTriggerResolver;
use Override;

/**
 * Asks for each agent in the inbox which message it may not answer by itself.
 */
final readonly class HeldMessageReader implements Contracts\HeldMessageReader
{
    public function __construct(
        private InboxAgentReader $agents,
        private ActorResolver $actors,
        private ReplyTriggerResolver $triggers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function heldIn(string $inboxId): Option
    {
        foreach ($this->agents->actorIdsIn($inboxId) as $actorId) {
            foreach ($this->triggers->heldFor($this->actors->actorOf($actorId), $inboxId) as $message) {
                return new Some($message->id);
            }
        }

        return new None();
    }
}

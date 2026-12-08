<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\ActorReference;
use App\Actors\Dtos\Support\ActorSelection;
use App\Agents\Models\PendingAgentMessage;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The messages waiting for the agent, oldest first, as many as one delivery hands over, locked.
 *
 * @extends AbstractResolver<Collection<int, PendingAgentMessage>>
 */
final class WaitingAgentMessageResolver extends AbstractResolver
{
    /**
     * @param  PendingAgentMessageResolver<Collection<int, PendingAgentMessage>>  $messages
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock]
        #[Scoped(PendingAgentMessageResolver::OWNED_BY, 'actor', PendingAgentMessageResolver::DELIVERY_BATCH)]
        private readonly PendingAgentMessageResolver $messages,

    ) {}

    /**
     * The resolver of the messages waiting for the agent.
     */
    public static function forAgent(ActorReference $agent): self
    {
        $selection = new ActorSelection($agent);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, PendingAgentMessage>
     */
    protected function resolveValue(): Collection
    {
        return $this->messages->resolve();
    }
}

<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Actors\Dtos\Support\PresenceSelection;
use App\Agents\Models\AgentSession;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The agent sessions present at the selection's moment, seen within its window.
 *
 * @extends AbstractResolver<Collection<int, AgentSession>>
 */
final class PresentSessionResolver extends AbstractResolver
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::PRESENT)]
        private readonly AgentSessionResolver $sessions,

    ) {}

    /**
     * The resolver of the sessions present for the selection.
     */
    public static function of(PresenceSelection $selection): self
    {
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, AgentSession>
     */
    protected function resolveValue(): Collection
    {
        return $this->sessions->resolve();
    }
}

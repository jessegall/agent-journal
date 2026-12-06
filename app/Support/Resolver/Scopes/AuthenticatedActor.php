<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\ResolverContext;

/**
 * The records of the signed-in actor, a user or an agent.
 */
readonly class AuthenticatedActor extends ActorScope
{
    public function __construct()
    {
        parent::__construct(Bind::inEntry('authentication', 'actor'));
    }

    public function resolve(ResolverContext $context): Actor
    {
        return $context->authenticatedActor();
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $actor = ActorReference::of($this->resolve($context));

        $query->{$this->predicate()}($actor);
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ActorSubject;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records of the actor its source gives, through the model's own link: owner, recipient or member.
 */
readonly class ActorScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return ActorSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Actor::class);
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        $actor = $this->actorIn($context);

        /**
         * @var class-string<ActorSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToActor($query, $actor);
    }

    /**
     * The actor whose records this scope keeps.
     */
    protected function actorIn(ResolverContext $context): ActorReference
    {
        return SourceValues::actorOf($this->source, $context);
    }
}

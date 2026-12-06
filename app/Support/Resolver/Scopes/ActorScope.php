<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Actors\Contracts\Actor;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ActorSubject;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;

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
}

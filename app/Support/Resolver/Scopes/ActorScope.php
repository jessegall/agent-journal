<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\Subjects\ActorSubject;

/**
 * Keeps the records of the actor its source gives, through the model's own link: owner, recipient or member.
 */
readonly class ActorScope implements Scope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return ActorSubject::class;
    }
}

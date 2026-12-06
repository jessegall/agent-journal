<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\Scope;
use App\Support\Resolver\Scopes\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\Subjects\SessionSubject;

/**
 * Keeps the records of the agent session its source gives.
 */
final readonly class SessionScope implements Scope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SessionSubject::class;
    }
}

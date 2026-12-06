<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\AgentSession;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Scopes\Contracts\ScopeSource;
use App\Support\Resolver\Scopes\Contracts\SourcedScope;
use App\Support\Resolver\Scopes\Subjects\SessionSubject;

/**
 * Keeps the records of the agent session its source gives.
 */
final readonly class SessionScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return SessionSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, AgentSession::class);
    }
}

<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\AgentSession;
use App\Models\Support\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the session its source gives, through the model's ofSession predicate.
 */
final readonly class SessionScope implements ClassScope, SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'sessionId';
    }

    public function predicate(): string
    {
        return 'ofSession';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, AgentSession::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}

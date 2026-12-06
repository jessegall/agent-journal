<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\AgentSession;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the session its source gives, through the model's ofSession predicate.
 */
final readonly class SessionScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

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

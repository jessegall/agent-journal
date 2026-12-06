<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\Agent;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the agent its source gives, through the model's ofAgent predicate.
 */
final readonly class AgentScope implements SourcedScope
{
    use RestrictsBySourceValue;

    public function __construct(public ScopeSource $source) {}

    public function predicate(): string
    {
        return 'ofAgent';
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Agent::class);
    }

    public function restrict(JournalBuilder $query, ResolverContext $context): void
    {
        $this->restrictBySource($query, $context, 'string');
    }
}

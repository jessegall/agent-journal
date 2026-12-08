<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\Agent;
use App\Models\Support\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\ClassScope;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\Scopes\Concerns\RestrictsBySourceValue;

/**
 * Keeps the records of the agent its source gives, through the model's ofAgent predicate.
 */
final readonly class AgentScope implements ClassScope, SourcedScope
{
    use RestrictsBySourceValue;

    protected static function conventionalPath(): string
    {
        return 'agentId';
    }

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

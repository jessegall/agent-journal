<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Agents\Models\Agent;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Reflection\Reflector;
use App\Support\Resolver\Contracts\AgentSubject;
use App\Support\Resolver\Contracts\ScopeSource;
use App\Support\Resolver\Contracts\SourcedScope;
use App\Support\Resolver\ResolverContext;

/**
 * Keeps the records of the agent its source gives.
 */
final readonly class AgentScope implements SourcedScope
{
    public function __construct(public ScopeSource $source) {}

    public function subjectContract(): string
    {
        return AgentSubject::class;
    }

    public function acceptsSourceOf(string $model): bool
    {
        return Reflector::matchesType($model, Agent::class);
    }

    public function restrict(JournalBuilder $query, string $subject, ResolverContext $context): void
    {
        $agentId = SourceValues::recordIdOf($this->source, $context);

        /**
         * @var class-string<AgentSubject> $subject the catalogue has checked it implements the contract
         */
        $subject::restrictToAgent($query, $agentId);
    }
}

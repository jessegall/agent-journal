<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of AgentStackRecordResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AgentStackRecordResolverScopes
{
    public function tickingOpenBatchFrom(string $stackId, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $stackId, int $limit) => $query->tickingOpenBatchFrom($stackId, $limit), $stackId, $limit));
    }

    public function runningHoldingAnyOf(array $typeKeys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $typeKeys) => $query->runningHoldingAnyOf($typeKeys), $typeKeys));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}

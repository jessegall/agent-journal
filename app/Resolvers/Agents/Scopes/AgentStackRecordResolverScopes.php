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
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function tickingOpenBatchFrom(string $stackId, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $stackId, int $limit) => $query->scopes(['tickingOpenBatchFrom' => [$stackId, $limit]]), $stackId, $limit));
    }

    /**
     * @param  list<string>  $typeKeys
     * @return $this
     *
     * @phpstan-return static
     */
    public function runningHoldingAnyOf(array $typeKeys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $typeKeys) => $query->scopes(['runningHoldingAnyOf' => [$typeKeys]]), $typeKeys));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function acrossEveryAgent(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossEveryAgent' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

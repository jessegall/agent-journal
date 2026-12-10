<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of TurnDispatchResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait TurnDispatchResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function nextDue(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['nextDue' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function heldBy(string $claim): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $claim) => $query->scopes(['heldBy' => [$claim]]), $claim));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function claimedBatch(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->scopes(['claimedBatch' => [$limit]]), $limit));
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
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

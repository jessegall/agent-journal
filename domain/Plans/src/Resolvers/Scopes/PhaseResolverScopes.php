<?php

declare(strict_types=1);

namespace Domain\Plans\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of PhaseResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait PhaseResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function holdingTask(string $taskId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $taskId) => $query->scopes(['holdingTask' => [$taskId]]), $taskId));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return $this
     *
     * @phpstan-return static
     */
    public function holdingAnyTask(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->scopes(['holdingAnyTask' => [$ids]]), $ids));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofPlan(string $planId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $planId) => $query->scopes(['ofPlan' => [$planId]]), $planId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function numbered(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->scopes(['numbered' => [$number]]), $number));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->scopes(['numberedInJournal' => [$number]]), $number));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->scopes(['withReference' => [$reference]]), $reference));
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
    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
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

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Tasks\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Domain\Tasks\Dtos\Support\TaskListQuery;

/**
 * The narrowings of TaskResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait TaskResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function listedBy(TaskListQuery $list): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, TaskListQuery $list) => $query->scopes(['listedBy' => [$list]]), $list));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function checkedByProcessRun(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['checkedByProcessRun' => [$runId]]), $runId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function hasRun(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['hasRun' => [$runId]]), $runId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function blockedShown(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['blockedShown' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function finishedSince(CarbonImmutable $since): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $since) => $query->scopes(['finishedSince' => [$since]]), $since));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function changedBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->scopes(['changedBetween' => [$from, $until]]), $from, $until));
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

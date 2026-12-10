<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Projects\Dtos\ProjectOwner;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ProjectFolderResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProjectFolderResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function inProject(ProjectOwner $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProjectOwner $owner) => $query->scopes(['inProject' => [$owner]]), $owner));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['forProject' => [$projectId]]), $projectId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofExport(string $export): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $export) => $query->scopes(['ofExport' => [$export]]), $export));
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

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}

<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Projects\Dtos\ProjectOwner;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectFolderResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProjectFolderResolverScopes
{
    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_PROJECTS = self::scopeForProjects(...);

    public const Closure REMOVED_PROJECT_IDS = self::scopeRemovedProjectIds(...);

    public const Closure ALLOWING_WORKTREES = self::scopeAllowingWorktrees(...);

    public const Closure READY = self::scopeReady(...);

    /**
     * Reads owner (ProjectOwner) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_PROJECT = self::scopeForProject(...);

    /**
     * Reads exports (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_EXPORTS = self::scopeOfExports(...);

    /**
     * Reads export (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_EXPORT = self::scopeOfExport(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForProjects(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->forProjects($ids), $input->ids);
    }

    public static function scopeRemovedProjectIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->removedProjectIds());
    }

    public static function scopeAllowingWorktrees(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->allowingWorktrees());
    }

    public static function scopeReady(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->ready());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProjectOwner $owner) => $query->inProject($owner), $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->forProject($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfExports(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $exports) => $query->ofExports($exports), $input->exports);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfExport(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $export) => $query->ofExport($export), $input->export);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedBefore(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCreatedAfter(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function forProjects(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->forProjects($ids), $ids));
    }

    public function removedProjectIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->removedProjectIds()));
    }

    public function allowingWorktrees(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->allowingWorktrees()));
    }

    public function ready(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->ready()));
    }

    public function inProject(ProjectOwner $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProjectOwner $owner) => $query->inProject($owner), $owner));
    }

    public function forProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->forProject($projectId), $projectId));
    }

    public function ofExports(array $exports): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $exports) => $query->ofExports($exports), $exports));
    }

    public function ofExport(string $export): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $export) => $query->ofExport($export), $export));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}

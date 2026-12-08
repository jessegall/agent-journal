<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProcessRunResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ProcessRunResolverScopes
{
    public const Closure CLEANING_BATCH = self::scopeCleaningBatch(...);

    public const Closure IDS = self::scopeIds(...);

    public const Closure WITH_ALL_SEGMENTS = self::scopeWithAllSegments(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure UNFINISHED_IN_PROJECT = self::scopeUnfinishedInProject(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    public const Closure SILENT_SINCE = self::scopeSilentSince(...);

    public const Closure OF_ACTOR_ID = self::scopeOfActorId(...);

    public const Closure OF_ADMISSION = self::scopeOfAdmission(...);

    public const Closure SILENT_OR_NEVER_HEARTBEAT_SINCE = self::scopeSilentOrNeverHeartbeatSince(...);

    public const Closure ACROSS_ACTORS = self::scopeAcrossActors(...);

    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure FOR_ACTOR = self::scopeForActor(...);

    public const Closure ACROSS_OWNERS = self::scopeAcrossOwners(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCleaningBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->cleaningBatch($ids), $input->ids);
    }

    public static function scopeIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->ids());
    }

    public static function scopeWithAllSegments(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withAllSegments());
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnfinishedInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->unfinishedInProject($projectId), $input->projectId);
    }

    public static function scopeUnfinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSilentSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentSince($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfActorId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->ofActorId($actorId), $input->actorId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfAdmission(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $admissionId) => $query->ofAdmission($admissionId), $input->admissionId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSilentOrNeverHeartbeatSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentOrNeverHeartbeatSince($moment), $input->moment);
    }

    public static function scopeAcrossActors(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOwnedBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByActor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $input->actor);
    }

    public static function scopeForActor(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forActor());
    }

    public static function scopeAcrossOwners(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossOwners());
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedBefore(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $input->moment);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeCreatedAfter(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $input->moment);
    }

    public static function scopeOldestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithId(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUpdatedSince(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}

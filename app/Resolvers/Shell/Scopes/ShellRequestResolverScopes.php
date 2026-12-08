<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Shell\Enums\RequestStatus;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShellRequestResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ShellRequestResolverScopes
{
    /**
     * Reads operation (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_OPERATION = self::scopeWithOperation(...);

    /**
     * Reads status (RequestStatus) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_STATUS = self::scopeWithStatus(...);

    /**
     * Reads operation (string) and bindingDigest (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_OPERATION = self::scopeForOperation(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure STILL_OPEN = self::scopeStillOpen(...);

    /**
     * Reads id (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OPERATION_OF = self::scopeOperationOf(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_PROJECT = self::scopeInProject(...);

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

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ID = self::scopeWithId(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ON_ID_PAGE = self::scopeOnIdPage(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AT_MOST = self::scopeAtMost(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithOperation(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $operation) => $query->withOperation($operation), $input->operation);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithStatus(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RequestStatus $status) => $query->withStatus($status), $input->status);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForOperation(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $operation, string $bindingDigest) => $query->forOperation($operation, $bindingDigest), $input->operation, $input->bindingDigest);
    }

    public static function scopeNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
    }

    public static function scopeStillOpen(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->stillOpen());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOperationOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->operationOf($id), $input->id);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeByActor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $input->actor);
    }

    public static function scopeAcrossProjects(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $input->projectId);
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

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string $ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->onIdPage($page), $input->page);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAtMost(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->atMost($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }
}

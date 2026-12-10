<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of RuleProposalResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait RuleProposalResolverScopes
{
    /**
     * Reads author (ActorReference) and requestId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure REQUESTED_BY = self::scopeRequestedBy(...);

    /**
     * Reads projectId (string), author (ActorReference) and requestId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure REQUESTED_IN_PROJECT = self::scopeRequestedInProject(...);

    /**
     * Reads requestId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_SHELL_REQUEST = self::scopeOfShellRequest(...);

    /**
     * Reads states (array|Builder|Closure) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_ANY_STATE = self::scopeWithAnyState(...);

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
    public static function scopeRequestedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $requestId) => $query->requestedBy($author, $requestId), $input->author, $input->requestId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeRequestedInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId, ActorReference $author, string $requestId) => $query->requestedInProject($projectId, $author, $requestId), $input->projectId, $input->author, $input->requestId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfShellRequest(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $requestId) => $query->ofShellRequest($requestId), $input->requestId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithAnyState(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $states) => $query->withAnyState($states), $input->states);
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

    public function requestedBy(ActorReference $author, string $requestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $author, string $requestId) => $query->requestedBy($author, $requestId), $author, $requestId));
    }

    public function requestedInProject(string $projectId, ActorReference $author, string $requestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId, ActorReference $author, string $requestId) => $query->requestedInProject($projectId, $author, $requestId), $projectId, $author, $requestId));
    }

    public function ofShellRequest(string $requestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $requestId) => $query->ofShellRequest($requestId), $requestId));
    }

    public function withAnyState(array|Builder|Closure $states): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|Builder|Closure $states) => $query->withAnyState($states), $states));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
    }

    public function inProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->inProject($projectId), $projectId));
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

<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Shell\Enums\RequestStatus;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ShellRequestResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function withOperation(string $operation): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $operation) => $query->withOperation($operation), $operation));
    }

    public function withStatus(RequestStatus $status): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RequestStatus $status) => $query->withStatus($status), $status));
    }

    public function forOperation(string $operation, string $bindingDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $operation, string $bindingDigest) => $query->forOperation($operation, $bindingDigest), $operation, $bindingDigest));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function stillOpen(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->stillOpen()));
    }

    public function operationOf(string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $id) => $query->operationOf($id), $id));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $actor));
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

    public function forRuleProposal(string $ruleProposalId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $ruleProposalId) => $query->whereRelatedKey('ruleProposal', $ruleProposalId), $ruleProposalId));
    }
}

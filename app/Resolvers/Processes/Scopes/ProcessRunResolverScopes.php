<?php

declare(strict_types=1);

namespace App\Resolvers\Processes\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProcessRunResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProcessRunResolverScopes
{
    public const Closure HOLDING_RECENTLY_WRITTEN_SEGMENTS = self::scopeHoldingRecentlyWrittenSegments(...);

    /**
     * Reads number (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_OUTPUT_NUMBERED = self::scopeHoldingOutputNumbered(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CLEANING_BATCH = self::scopeCleaningBatch(...);

    /**
     * Reads ids (array|string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ANY_ACTOR_AMONG = self::scopeAnyActorAmong(...);

    public const Closure IDS = self::scopeIds(...);

    public const Closure WITH_ALL_SEGMENTS = self::scopeWithAllSegments(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNFINISHED_IN_PROJECT = self::scopeUnfinishedInProject(...);

    public const Closure UNFINISHED = self::scopeUnfinished(...);

    /**
     * Reads limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LOST_CANDIDATES = self::scopeLostCandidates(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SILENT_SINCE = self::scopeSilentSince(...);

    /**
     * Reads actorId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ACTOR_ID = self::scopeOfActorId(...);

    /**
     * Reads actorId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TERMINAL_OF = self::scopeTerminalOf(...);

    /**
     * Reads admissionId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_ADMISSION = self::scopeOfAdmission(...);

    /**
     * Reads moment (CarbonImmutable) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SILENT_OR_NEVER_HEARTBEAT_SINCE = self::scopeSilentOrNeverHeartbeatSince(...);

    public const Closure ACROSS_ACTORS = self::scopeAcrossActors(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OWNED_BY = self::scopeOwnedBy(...);

    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure BY_ACTOR = self::scopeByActor(...);

    public const Closure FOR_ACTOR = self::scopeForActor(...);

    public const Closure ACROSS_OWNERS = self::scopeAcrossOwners(...);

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

    public static function scopeHoldingRecentlyWrittenSegments(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->holdingRecentlyWrittenSegments());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingOutputNumbered(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->holdingOutputNumbered($number), $input->number);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeCleaningBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->cleaningBatch($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAnyActorAmong(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->anyActorAmong($ids), $input->ids);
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
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnfinishedInProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->unfinishedInProject($projectId), $input->projectId);
    }

    public static function scopeUnfinished(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeLostCandidates(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->lostCandidates($limit), $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSilentSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentSince($moment), $input->moment);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfActorId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->ofActorId($actorId), $input->actorId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTerminalOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->terminalOf($actorId), $input->actorId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfAdmission(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $admissionId) => $query->ofAdmission($admissionId), $input->admissionId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSilentOrNeverHeartbeatSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentOrNeverHeartbeatSince($moment), $input->moment);
    }

    public static function scopeAcrossActors(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOwnedBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeByActor(PropertyTarget $input): ClosureScope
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

    public function holdingRecentlyWrittenSegments(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingRecentlyWrittenSegments()));
    }

    public function holdingOutputNumbered(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->holdingOutputNumbered($number), $number));
    }

    public function cleaningBatch(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->cleaningBatch($ids), $ids));
    }

    public function anyActorAmong(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->anyActorAmong($ids), $ids));
    }

    public function ids(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->ids()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function unfinishedInProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->unfinishedInProject($projectId), $projectId));
    }

    public function unfinished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unfinished()));
    }

    public function lostCandidates(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->lostCandidates($limit), $limit));
    }

    public function silentSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentSince($moment), $moment));
    }

    public function ofActorId(string $actorId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->ofActorId($actorId), $actorId));
    }

    public function terminalOf(string $actorId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $actorId) => $query->terminalOf($actorId), $actorId));
    }

    public function ofAdmission(string $admissionId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $admissionId) => $query->ofAdmission($admissionId), $admissionId));
    }

    public function silentOrNeverHeartbeatSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->silentOrNeverHeartbeatSince($moment), $moment));
    }

    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors()));
    }

    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $actor));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $actor));
    }

    public function forActor(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->forActor()));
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
}

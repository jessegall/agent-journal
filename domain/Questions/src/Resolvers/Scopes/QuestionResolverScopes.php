<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of QuestionResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait QuestionResolverScopes
{
    /**
     * Reads actor (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure INVOLVING = self::scopeInvolving(...);

    /**
     * Reads sender (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SENT_BY = self::scopeSentBy(...);

    /**
     * Reads member (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_INBOX_OF = self::scopeInInboxOf(...);

    /**
     * Reads recipient (ActorReference) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure TARGETED_TO = self::scopeTargetedTo(...);

    /**
     * Reads recipient (ActorReference) and limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_WAITING_ANSWER = self::scopeWithWaitingAnswer(...);

    /**
     * Reads targetId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_TARGET = self::scopeOfTarget(...);

    /**
     * Reads targetType (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_TARGET_TYPE = self::scopeWithTargetType(...);

    public const Closure UNANSWERED_NEWEST_FIRST = self::scopeUnansweredNewestFirst(...);

    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOR_INBOX = self::scopeForInbox(...);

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
    public static function scopeInvolving(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->involving($actor), $input->actor);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSentBy(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $sender) => $query->sentBy($sender), $input->sender);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInInboxOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $member) => $query->inInboxOf($member), $input->member);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeTargetedTo(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->targetedTo($recipient), $input->recipient);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithWaitingAnswer(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient, int $limit) => $query->withWaitingAnswer($recipient, $limit), $input->recipient, $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfTarget(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetId) => $query->ofTarget($targetId), $input->targetId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithTargetType(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetType) => $query->withTargetType($targetType), $input->targetType);
    }

    public static function scopeUnansweredNewestFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeForInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $input->inboxId);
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

    public function involving(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->involving($actor), $actor));
    }

    public function sentBy(ActorReference $sender): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $sender) => $query->sentBy($sender), $sender));
    }

    public function inInboxOf(ActorReference $member): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $member) => $query->inInboxOf($member), $member));
    }

    public function targetedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->targetedTo($recipient), $recipient));
    }

    public function withWaitingAnswer(ActorReference $recipient, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient, int $limit) => $query->withWaitingAnswer($recipient, $limit), $recipient, $limit));
    }

    public function ofTarget(string $targetId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $targetId) => $query->ofTarget($targetId), $targetId));
    }

    public function withTargetType(string $targetType): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $targetType) => $query->withTargetType($targetType), $targetType));
    }

    public function unansweredNewestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()));
    }

    public function forInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $inboxId));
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

    public function ofInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->whereRelatedKey('inbox', $inboxId), $inboxId));
    }
}

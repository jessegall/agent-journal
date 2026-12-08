<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of QuestionResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait QuestionResolverScopes
{
    public const Closure INVOLVING = self::scopeInvolving(...);

    public const Closure SENT_BY = self::scopeSentBy(...);

    public const Closure IN_INBOX_OF = self::scopeInInboxOf(...);

    public const Closure TARGETED_TO = self::scopeTargetedTo(...);

    public const Closure WITH_WAITING_ANSWER = self::scopeWithWaitingAnswer(...);

    public const Closure OF_TARGET = self::scopeOfTarget(...);

    public const Closure WITH_TARGET_TYPE = self::scopeWithTargetType(...);

    public const Closure UNANSWERED_NEWEST_FIRST = self::scopeUnansweredNewestFirst(...);

    public const Closure FOR_INBOX = self::scopeForInbox(...);

    public const Closure ACROSS_PROJECTS = self::scopeAcrossProjects(...);

    public const Closure IN_PROJECT = self::scopeInProject(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInvolving(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->involving($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeSentBy(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $sender) => $query->sentBy($sender), $input->sender);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInInboxOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $member) => $query->inInboxOf($member), $input->member);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeTargetedTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->targetedTo($recipient), $input->recipient);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithWaitingAnswer(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient, int $limit) => $query->withWaitingAnswer($recipient, $limit), $input->recipient, $input->limit);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfTarget(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetId) => $query->ofTarget($targetId), $input->targetId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithTargetType(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $targetType) => $query->withTargetType($targetType), $input->targetType);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnansweredNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForInbox(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAcrossProjects(InputProxy $input): ClosureScope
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

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst());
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

<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Builder;

/**
 * The scopes of ChatResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ChatResolverScopes
{
    public const Closure WITH_QUESTION_ENTRIES = self::scopeWithQuestionEntries(...);

    public const Closure SHOWING_SOURCE = self::scopeShowingSource(...);

    public const Closure DOCKING_RECORD = self::scopeDockingRecord(...);

    public const Closure CONVERSATIONS = self::scopeConversations(...);

    public const Closure WITHOUT_SCRIPT_EDITOR = self::scopeWithoutScriptEditor(...);

    public const Closure NEWEST_UP_TO = self::scopeNewestUpTo(...);

    public const Closure OLDEST_UP_TO = self::scopeOldestUpTo(...);

    public const Closure FOR_INBOX = self::scopeForInbox(...);

    public const Closure WITH_MEMBER_COUNT = self::scopeWithMemberCount(...);

    public const Closure ACTIVE = self::scopeActive(...);

    public const Closure ADDRESSED_TO = self::scopeAddressedTo(...);

    public const Closure WITH_EXACTLY = self::scopeWithExactly(...);

    public const Closure FORWARDING = self::scopeForwarding(...);

    public const Closure NAMED = self::scopeNamed(...);

    public const Closure UNNAMED = self::scopeUnnamed(...);

    public const Closure WITHOUT_IDS = self::scopeWithoutIds(...);

    public const Closure HOLDING_MESSAGE = self::scopeHoldingMessage(...);

    public const Closure HOLDING_MESSAGES_WITH_READS = self::scopeHoldingMessagesWithReads(...);

    public const Closure WITH_MESSAGES_SENT_BETWEEN = self::scopeWithMessagesSentBetween(...);

    public const Closure ATTACHED_TO = self::scopeAttachedTo(...);

    public const Closure WITH_NAME = self::scopeWithName(...);

    public const Closure LABEL_HOLDING = self::scopeLabelHolding(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithQuestionEntries(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->withQuestionEntries($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeShowingSource(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $source) => $query->showingSource($source), $input->source);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDockingRecord(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->dockingRecord($type, $id), $input->type, $input->id);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeConversations(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->conversations());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithoutScriptEditor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withoutScriptEditor());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNewestUpTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->newestUpTo($limit), $input->limit);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOldestUpTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->oldestUpTo($limit), $input->limit);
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
    public static function scopeWithMemberCount(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, int $count) => $query->withMemberCount($count), $input->count);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeActive(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->active());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAddressedTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->addressedTo($members), $input->members);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithExactly(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->withExactly($members), $input->members);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeForwarding(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->forwarding());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNamed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->named());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnnamed(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unnamed());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithoutIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, Builder $ids) => $query->withoutIds($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingMessage(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $messageId) => $query->holdingMessage($messageId), $input->messageId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingMessagesWithReads(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->holdingMessagesWithReads($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithMessagesSentBetween(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->withMessagesSentBetween($from, $until), $input->from, $input->until);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeAttachedTo(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->attachedTo($actor), $input->actor);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithName(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->withName($name), $input->name);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLabelHolding(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->labelHolding($words), $input->words);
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

<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Models\Support\JournalBuilder;
use App\Projects\Dtos\ProjectSelection;
use App\Support\Resolver\InputProxy;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of AgentResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait AgentResolverScopes
{
    public const Closure FOCUSED_ON_ANY_OF = self::scopeFocusedOnAnyOf(...);

    public const Closure HOLDING_RESTART = self::scopeHoldingRestart(...);

    public const Closure HOLDING_RESTARTS = self::scopeHoldingRestarts(...);

    public const Closure WITH_LATEST_SESSION = self::scopeWithLatestSession(...);

    public const Closure OF_PROFILE = self::scopeOfProfile(...);

    public const Closure UNRETIRED = self::scopeUnretired(...);

    public const Closure BY_NAME = self::scopeByName(...);

    public const Closure IN_SELECTION = self::scopeInSelection(...);

    public const Closure ACTIVE_MEMBER_OF_INBOX = self::scopeActiveMemberOfInbox(...);

    public const Closure CHILDREN_OF = self::scopeChildrenOf(...);

    public const Closure NOT_DELETED = self::scopeNotDeleted(...);

    public const Closure NOT_SUBAGENTS = self::scopeNotSubagents(...);

    public const Closure WITH_LIST_ITEM_RELATIONS = self::scopeWithListItemRelations(...);

    public const Closure EDITING_SCRIPT = self::scopeEditingScript(...);

    public const Closure DUE_SCRIPT_EDITOR = self::scopeDueScriptEditor(...);

    public const Closure WITHOUT_SCRIPT_EDITOR_BINDING = self::scopeWithoutScriptEditorBinding(...);

    public const Closure LAST_WORKED_FIRST = self::scopeLastWorkedFirst(...);

    public const Closure WORKING_IN = self::scopeWorkingIn(...);

    public const Closure PROJECT_REMOVAL_BATCH = self::scopeProjectRemovalBatch(...);

    public const Closure OUTSIDE_PROJECT = self::scopeOutsideProject(...);

    public const Closure LISTED_WITH_PROJECT = self::scopeListedWithProject(...);

    public const Closure HOLDING_DEFAULT_INBOX = self::scopeHoldingDefaultInbox(...);

    public const Closure DEFAULT_INBOX_IDS = self::scopeDefaultInboxIds(...);

    public const Closure BY_CREATED_AT = self::scopeByCreatedAt(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

    public const Closure CREATED_BEFORE = self::scopeCreatedBefore(...);

    public const Closure CREATED_AFTER = self::scopeCreatedAfter(...);

    public const Closure WITH_ID = self::scopeWithId(...);

    public const Closure UPDATED_SINCE = self::scopeUpdatedSince(...);

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeFocusedOnAnyOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->focusedOnAnyOf($records), $input->records);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingRestart(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $restartId) => $query->holdingRestart($restartId), $input->restartId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingRestarts(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $ids) => $query->holdingRestarts($ids), $input->ids);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithLatestSession(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withLatestSession());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOfProfile(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $profile) => $query->ofProfile($profile), $input->profile);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeUnretired(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unretired());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByName(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byName());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeInSelection(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProjectSelection $selection) => $query->inSelection($selection), $input->selection);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeActiveMemberOfInbox(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->activeMemberOfInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeChildrenOf(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $parentIds) => $query->childrenOf($parentIds), $input->parentIds);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNotDeleted(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->notDeleted());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeNotSubagents(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->notSubagents());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithListItemRelations(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withListItemRelations());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeEditingScript(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $source, string $owner) => $query->editingScript($source, $owner), $input->source, $input->owner);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDueScriptEditor(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now, int $limit) => $query->dueScriptEditor($now, $limit), $input->now, $input->limit);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWithoutScriptEditorBinding(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withoutScriptEditorBinding());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeLastWorkedFirst(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastWorkedFirst());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeWorkingIn(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->workingIn($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeProjectRemovalBatch(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->projectRemovalBatch($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeOutsideProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->outsideProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeListedWithProject(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->listedWithProject($projectId), $input->projectId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeHoldingDefaultInbox(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeDefaultInboxIds(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds());
    }

    /**
     * @param  InputProxy<object>  $input
     */
    public static function scopeByCreatedAt(InputProxy $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byCreatedAt());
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

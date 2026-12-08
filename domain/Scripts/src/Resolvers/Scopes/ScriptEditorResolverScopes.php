<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Projects\Dtos\ProjectSelection;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ScriptEditorResolver by name, written by tools/refactoring/resolver-scopes.php.
 */
trait ScriptEditorResolverScopes
{
    /**
     * Reads source (string) and owner (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure EDITING_SCRIPT = self::scopeEditingScript(...);

    /**
     * Reads now (CarbonImmutable) and limit (int) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure DUE_SCRIPT_EDITOR = self::scopeDueScriptEditor(...);

    /**
     * Reads records (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure FOCUSED_ON_ANY_OF = self::scopeFocusedOnAnyOf(...);

    public const Closure WITH_LATEST_SESSION = self::scopeWithLatestSession(...);

    /**
     * Reads profile (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_PROFILE = self::scopeOfProfile(...);

    public const Closure UNRETIRED = self::scopeUnretired(...);

    public const Closure BY_NAME = self::scopeByName(...);

    /**
     * Reads selection (ProjectSelection) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure IN_SELECTION = self::scopeInSelection(...);

    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ACTIVE_MEMBER_OF_INBOX = self::scopeActiveMemberOfInbox(...);

    /**
     * Reads parentIds (array) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CHILDREN_OF = self::scopeChildrenOf(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LISTED_CHILDREN_OF = self::scopeListedChildrenOf(...);

    /**
     * Reads agentId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure SUBAGENT_LIST_OF = self::scopeSubagentListOf(...);

    public const Closure NOT_DELETED = self::scopeNotDeleted(...);

    public const Closure NOT_SUBAGENTS = self::scopeNotSubagents(...);

    public const Closure WITH_LIST_ITEM_RELATIONS = self::scopeWithListItemRelations(...);

    public const Closure LAST_WORKED_FIRST = self::scopeLastWorkedFirst(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WORKING_IN = self::scopeWorkingIn(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure PROJECT_REMOVAL_BATCH = self::scopeProjectRemovalBatch(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OUTSIDE_PROJECT = self::scopeOutsideProject(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure LISTED_WITH_PROJECT = self::scopeListedWithProject(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure ASSIGNED_LISTING_IN = self::scopeAssignedListingIn(...);

    /**
     * Reads projectId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OTHER_LISTING_OUTSIDE = self::scopeOtherListingOutside(...);

    /**
     * Reads inboxId (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_DEFAULT_INBOX = self::scopeHoldingDefaultInbox(...);

    public const Closure DEFAULT_INBOX_IDS = self::scopeDefaultInboxIds(...);

    public const Closure BY_CREATED_AT = self::scopeByCreatedAt(...);

    public const Closure OLDEST_FIRST = self::scopeOldestFirst(...);

    public const Closure NEWEST_FIRST = self::scopeNewestFirst(...);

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
    public static function scopeEditingScript(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $source, string $owner) => $query->editingScript($source, $owner), $input->source, $input->owner);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeDueScriptEditor(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now, int $limit) => $query->dueScriptEditor($now, $limit), $input->now, $input->limit);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeFocusedOnAnyOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $records) => $query->focusedOnAnyOf($records), $input->records);
    }

    public static function scopeWithLatestSession(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withLatestSession());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOfProfile(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $profile) => $query->ofProfile($profile), $input->profile);
    }

    public static function scopeUnretired(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->unretired());
    }

    public static function scopeByName(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byName());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeInSelection(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, ProjectSelection $selection) => $query->inSelection($selection), $input->selection);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeActiveMemberOfInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->activeMemberOfInbox($inboxId), $input->inboxId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeChildrenOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, array $parentIds) => $query->childrenOf($parentIds), $input->parentIds);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListedChildrenOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->listedChildrenOf($agentId), $input->agentId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeSubagentListOf(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->subagentListOf($agentId), $input->agentId);
    }

    public static function scopeNotDeleted(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->notDeleted());
    }

    public static function scopeNotSubagents(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->notSubagents());
    }

    public static function scopeWithListItemRelations(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withListItemRelations());
    }

    public static function scopeLastWorkedFirst(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->lastWorkedFirst());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWorkingIn(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->workingIn($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeProjectRemovalBatch(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->projectRemovalBatch($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOutsideProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->outsideProject($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeListedWithProject(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->listedWithProject($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAssignedListingIn(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->assignedListingIn($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeOtherListingOutside(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->otherListingOutside($projectId), $input->projectId);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingDefaultInbox(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $input->inboxId);
    }

    public static function scopeDefaultInboxIds(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds());
    }

    public static function scopeByCreatedAt(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->byCreatedAt());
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

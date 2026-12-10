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
 * The scopes of ScriptEditorResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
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
     * Reads profile (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure OF_PROFILE = self::scopeOfProfile(...);

    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure UNRETIRED_ON_ID_PAGE = self::scopeUnretiredOnIdPage(...);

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
     * Reads parentIds (array|string) from the handler's input.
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
    public static function scopeOfProfile(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $profile) => $query->ofProfile($profile), $input->profile);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUnretiredOnIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->unretiredOnIdPage($page), $input->page);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$parentIds) => $query->childrenOf($parentIds), $input->parentIds);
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
        return new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $input->ids);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeUpdatedSince(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $input->moment);
    }

    public function editingScript(string $source, string $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $source, string $owner) => $query->editingScript($source, $owner), $source, $owner));
    }

    public function dueScriptEditor(CarbonImmutable $now, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now, int $limit) => $query->dueScriptEditor($now, $limit), $now, $limit));
    }

    public function ofProfile(string $profile): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $profile) => $query->ofProfile($profile), $profile));
    }

    public function unretiredOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->unretiredOnIdPage($page), $page));
    }

    public function unretired(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unretired()));
    }

    public function byName(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byName()));
    }

    public function inSelection(ProjectSelection $selection): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProjectSelection $selection) => $query->inSelection($selection), $selection));
    }

    public function activeMemberOfInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->activeMemberOfInbox($inboxId), $inboxId));
    }

    public function childrenOf(array|string ...$parentIds): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$parentIds) => $query->childrenOf($parentIds), $parentIds));
    }

    public function listedChildrenOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->listedChildrenOf($agentId), $agentId));
    }

    public function subagentListOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->subagentListOf($agentId), $agentId));
    }

    public function notDeleted(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->notDeleted()));
    }

    public function notSubagents(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->notSubagents()));
    }

    public function withListItemRelations(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withListItemRelations()));
    }

    public function lastWorkedFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->lastWorkedFirst()));
    }

    public function workingIn(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->workingIn($projectId), $projectId));
    }

    public function projectRemovalBatch(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->projectRemovalBatch($projectId), $projectId));
    }

    public function outsideProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->outsideProject($projectId), $projectId));
    }

    public function listedWithProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->listedWithProject($projectId), $projectId));
    }

    public function assignedListingIn(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->assignedListingIn($projectId), $projectId));
    }

    public function otherListingOutside(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->otherListingOutside($projectId), $projectId));
    }

    public function holdingDefaultInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->holdingDefaultInbox($inboxId), $inboxId));
    }

    public function defaultInboxIds(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->defaultInboxIds()));
    }

    public function byCreatedAt(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byCreatedAt()));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdBefore($moment), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->createdAfter($moment), $moment));
    }

    public function withId(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->withId($ids), $ids));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function forAgentSession(string $agentSessionId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentSessionId) => $query->whereRelatedKey('agentSessions', $agentSessionId), $agentSessionId));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }

    public function ofDefaultInbox(string $defaultInboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $defaultInboxId) => $query->whereRelatedKey('defaultInbox', $defaultInboxId), $defaultInboxId));
    }

    public function ofParentAgent(string $parentAgentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $parentAgentId) => $query->whereRelatedKey('parentAgent', $parentAgentId), $parentAgentId));
    }
}

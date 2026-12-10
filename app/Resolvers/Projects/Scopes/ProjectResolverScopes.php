<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\PropertyTarget;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Closure;

/**
 * The scopes of ProjectResolver by name, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProjectResolverScopes
{
    /**
     * Reads page (IdListPage) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure CATALOGUE_ID_PAGE = self::scopeCatalogueIdPage(...);

    public const Closure HOLDING_REMOVING_WORKTREES = self::scopeHoldingRemovingWorktrees(...);

    public const Closure HAVING_LINKED_FOLDER = self::scopeHavingLinkedFolder(...);

    /**
     * Reads digest (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure HOLDING_LINKED_FOLDER_KEY = self::scopeHoldingLinkedFolderKey(...);

    public const Closure WITHOUT_REMOVED_FOLDER = self::scopeWithoutRemovedFolder(...);

    public const Closure IN_LABEL_ORDER = self::scopeInLabelOrder(...);

    public const Closure LISTED = self::scopeListed(...);

    /**
     * Reads key (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_KEY = self::scopeWithKey(...);

    /**
     * Reads folderName (string) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure WITH_FOLDER_NAME = self::scopeWithFolderName(...);

    public const Closure IN_ID_ORDER = self::scopeInIdOrder(...);

    /**
     * Reads id (string|null) from the handler's input.
     * Give other properties right after the constant, in this order.
     */
    public const Closure AFTER_ID = self::scopeAfterId(...);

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
    public static function scopeCatalogueIdPage(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->catalogueIdPage($page), $input->page);
    }

    public static function scopeHoldingRemovingWorktrees(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->holdingRemovingWorktrees());
    }

    public static function scopeHavingLinkedFolder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->havingLinkedFolder());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeHoldingLinkedFolderKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->holdingLinkedFolderKey($digest), $input->digest);
    }

    public static function scopeWithoutRemovedFolder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder());
    }

    public static function scopeInLabelOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inLabelOrder());
    }

    public static function scopeListed(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->listed());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithKey(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->withKey($key), $input->key);
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeWithFolderName(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->withFolderName($folderName), $input->folderName);
    }

    public static function scopeInIdOrder(): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder());
    }

    /**
     * @param  PropertyTarget<object>  $input
     */
    public static function scopeAfterId(PropertyTarget $input): ClosureScope
    {
        return new ClosureScope(static fn (JournalBuilder $query, string|null $id = null) => $query->afterId($id), $input->id);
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

    public function catalogueIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->catalogueIdPage($page), $page));
    }

    public function holdingRemovingWorktrees(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingRemovingWorktrees()));
    }

    public function havingLinkedFolder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->havingLinkedFolder()));
    }

    public function holdingLinkedFolderKey(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->holdingLinkedFolderKey($digest), $digest));
    }

    public function withoutRemovedFolder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withoutRemovedFolder()));
    }

    public function inLabelOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->inLabelOrder()));
    }

    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->listed()));
    }

    public function withKey(string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->withKey($key), $key));
    }

    public function withFolderName(string $folderName): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->withFolderName($folderName), $folderName));
    }

    public function inIdOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->inIdOrder()));
    }

    public function afterId(string|null $id = null): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string|null $id = null) => $query->afterId($id), $id));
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

    public function forActivityEntry(string $activityEntryId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $activityEntryId) => $query->whereRelatedKey('activityEntries', $activityEntryId), $activityEntryId));
    }

    public function forAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('agents', $agentId), $agentId));
    }

    public function forClassificationRule(string $classificationRuleId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $classificationRuleId) => $query->whereRelatedKey('classificationRules', $classificationRuleId), $classificationRuleId));
    }

    public function forProjectFolder(string $projectFolderId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectFolderId) => $query->whereRelatedKey('folders', $projectFolderId), $projectFolderId));
    }

    public function forModuleRuleBundle(string $moduleRuleBundleId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $moduleRuleBundleId) => $query->whereRelatedKey('moduleRuleBundles', $moduleRuleBundleId), $moduleRuleBundleId));
    }

    public function forProcessRun(string $processRunId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $processRunId) => $query->whereRelatedKey('processRuns', $processRunId), $processRunId));
    }

    public function forRuleProposal(string $ruleProposalId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $ruleProposalId) => $query->whereRelatedKey('ruleProposals', $ruleProposalId), $ruleProposalId));
    }

    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }

    public function forShellCommandClassification(string $shellCommandClassificationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shellCommandClassificationId) => $query->whereRelatedKey('shellCommandClassifications', $shellCommandClassificationId), $shellCommandClassificationId));
    }

    public function forShellRequest(string $shellRequestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shellRequestId) => $query->whereRelatedKey('shellRequests', $shellRequestId), $shellRequestId));
    }

    public function forLink(string $linkId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->whereRelatedKey('projectLinks', $linkId), $linkId));
    }
}

<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ProjectResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProjectResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function catalogueIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['catalogueIdPage' => [$page]]), $page));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function holdingRemovingWorktrees(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['holdingRemovingWorktrees' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function havingLinkedFolder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['havingLinkedFolder' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function holdingLinkedFolderKey(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->scopes(['holdingLinkedFolderKey' => [$digest]]), $digest));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['listed' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withKey(string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->scopes(['withKey' => [$key]]), $key));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function selectedBy(string $selectionKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $selectionKey) => $query->scopes(['selectedBy' => [$selectionKey]]), $selectionKey));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withFolderName(string $folderName): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->scopes(['withFolderName' => [$folderName]]), $folderName));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forActivityEntry(string $activityEntryId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $activityEntryId) => $query->whereRelatedKey('activityEntries', $activityEntryId), $activityEntryId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('agents', $agentId), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forClassificationRule(string $classificationRuleId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $classificationRuleId) => $query->whereRelatedKey('classificationRules', $classificationRuleId), $classificationRuleId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forProjectFolder(string $projectFolderId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectFolderId) => $query->whereRelatedKey('folders', $projectFolderId), $projectFolderId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forModuleRuleBundle(string $moduleRuleBundleId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $moduleRuleBundleId) => $query->whereRelatedKey('moduleRuleBundles', $moduleRuleBundleId), $moduleRuleBundleId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forProcessRun(string $processRunId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $processRunId) => $query->whereRelatedKey('processRuns', $processRunId), $processRunId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forRuleProposal(string $ruleProposalId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $ruleProposalId) => $query->whereRelatedKey('ruleProposals', $ruleProposalId), $ruleProposalId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forShellCommandClassification(string $shellCommandClassificationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shellCommandClassificationId) => $query->whereRelatedKey('shellCommandClassifications', $shellCommandClassificationId), $shellCommandClassificationId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forShellRequest(string $shellRequestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shellRequestId) => $query->whereRelatedKey('shellRequests', $shellRequestId), $shellRequestId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forLink(string $linkId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->whereRelatedKey('projectLinks', $linkId), $linkId));
    }
}

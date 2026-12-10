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
    public function catalogueIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['catalogueIdPage' => [$page]]), $page));
    }

    public function holdingRemovingWorktrees(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['holdingRemovingWorktrees' => []])));
    }

    public function havingLinkedFolder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['havingLinkedFolder' => []])));
    }

    public function holdingLinkedFolderKey(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->scopes(['holdingLinkedFolderKey' => [$digest]]), $digest));
    }

    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['listed' => []])));
    }

    public function withKey(string $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key) => $query->scopes(['withKey' => [$key]]), $key));
    }

    public function selectedBy(string $selectionKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $selectionKey) => $query->scopes(['selectedBy' => [$selectionKey]]), $selectionKey));
    }

    public function withFolderName(string $folderName): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $folderName) => $query->scopes(['withFolderName' => [$folderName]]), $folderName));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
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

<?php

declare(strict_types=1);

namespace Domain\Scripts\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ScriptEditorResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ScriptEditorResolverScopes
{
    public function editingScript(string $source, string $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $source, string $owner) => $query->scopes(['editingScript' => [
            $source,
            $owner,
        ]]), $source, $owner));
    }

    public function dueScriptEditor(CarbonImmutable $now, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now, int $limit) => $query->scopes(['dueScriptEditor' => [
            $now,
            $limit,
        ]]), $now, $limit));
    }

    public function unretiredOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['unretiredOnIdPage' => [$page]]), $page));
    }

    public function byName(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['byName' => []])));
    }

    public function activeMemberOfInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->scopes(['activeMemberOfInbox' => [$inboxId]]), $inboxId));
    }

    public function listedChildrenOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['listedChildrenOf' => [$agentId]]), $agentId));
    }

    public function subagentListOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['subagentListOf' => [$agentId]]), $agentId));
    }

    public function projectRemovalBatch(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['projectRemovalBatch' => [$projectId]]), $projectId));
    }

    public function assignedListingIn(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['assignedListingIn' => [$projectId]]), $projectId));
    }

    public function otherListingOutside(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['otherListingOutside' => [$projectId]]), $projectId));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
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

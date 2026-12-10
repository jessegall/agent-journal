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
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function editingScript(string $source, string $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $source, string $owner) => $query->scopes(['editingScript' => [$source, $owner]]), $source, $owner));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function dueScriptEditor(CarbonImmutable $now, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $now, int $limit) => $query->scopes(['dueScriptEditor' => [$now, $limit]]), $now, $limit));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function unretiredOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['unretiredOnIdPage' => [$page]]), $page));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function byName(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['byName' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function activeMemberOfInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->scopes(['activeMemberOfInbox' => [$inboxId]]), $inboxId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function listedChildrenOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['listedChildrenOf' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function subagentListOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['subagentListOf' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function projectRemovalBatch(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['projectRemovalBatch' => [$projectId]]), $projectId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function assignedListingIn(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['assignedListingIn' => [$projectId]]), $projectId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function otherListingOutside(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['otherListingOutside' => [$projectId]]), $projectId));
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
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forAgentSession(string $agentSessionId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentSessionId) => $query->whereRelatedKey('agentSessions', $agentSessionId), $agentSessionId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofDefaultInbox(string $defaultInboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $defaultInboxId) => $query->whereRelatedKey('defaultInbox', $defaultInboxId), $defaultInboxId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofParentAgent(string $parentAgentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $parentAgentId) => $query->whereRelatedKey('parentAgent', $parentAgentId), $parentAgentId));
    }
}

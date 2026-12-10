<?php

declare(strict_types=1);

namespace App\Resolvers\Agents\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of AgentSessionResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AgentSessionResolverScopes
{
    public function withRunningDriver(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withRunningDriver()));
    }

    public function havingUnwatchedTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->havingUnwatchedTurns()));
    }

    public function departingBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->departingBatch()));
    }

    public function idleDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->idleDriverBatch()));
    }

    public function stoppingDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->stoppingDriverBatch()));
    }

    public function ofAccounts(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofAccounts($ids), $ids));
    }

    public function recentOfEachAccount(int $limit, array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit, array|string ...$ids) => $query->recentOfEachAccount($limit, $ids), $limit, $ids));
    }

    public function holdingProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->holdingProject($projectId), $projectId));
    }

    public function withTakenTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->withTakenTurns()));
    }

    public function staying(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->staying()));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function holdingPassedUncertifiedStops(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingPassedUncertifiedStops()));
    }

    public function liveForAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->liveForAgent($agentId), $agentId));
    }

    public function runningFor(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->runningFor($agentId), $agentId));
    }

    public function runningInInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->runningInInbox($inboxId), $inboxId));
    }

    public function countingTurnsSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->countingTurnsSince($moment), $moment));
    }

    public function failedRecentFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->failedRecentFirst()));
    }

    public function ofInboxMembers(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->ofInboxMembers($ids), $ids));
    }

    public function revocationBatch(StartProfileKey $key, int $revision): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->revocationBatch($key, $revision), $key, $revision));
    }

    public function ofAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->ofAgent($agentId), $agentId));
    }

    public function historyOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->historyOf($agentId), $agentId));
    }

    public function withSessionTokenDigest(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->withSessionTokenDigest($digest), $digest));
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

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofSkillGeneration(string $skillGenerationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $skillGenerationId) => $query->whereRelatedKey('skillGeneration', $skillGenerationId), $skillGenerationId));
    }
}

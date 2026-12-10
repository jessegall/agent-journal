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
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withRunningDriver(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['withRunningDriver' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function havingUnwatchedTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['havingUnwatchedTurns' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function departingBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['departingBatch' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function idleDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['idleDriverBatch' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function stoppingDriverBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['stoppingDriverBatch' => []])));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofAccounts(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->scopes(['ofAccounts' => [$ids]]), $ids));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return $this
     *
     * @phpstan-return static
     */
    public function recentOfEachAccount(int $limit, array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit, array|string ...$ids) => $query->scopes(['recentOfEachAccount' => [$limit, $ids]]), $limit, $ids));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function holdingProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->scopes(['holdingProject' => [$projectId]]), $projectId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withTakenTurns(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['withTakenTurns' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function staying(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['staying' => []])));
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
    public function holdingPassedUncertifiedStops(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['holdingPassedUncertifiedStops' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function liveForAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['liveForAgent' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function runningFor(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['runningFor' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function runningInInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->scopes(['runningInInbox' => [$inboxId]]), $inboxId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function countingTurnsSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['countingTurnsSince' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function failedRecentFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['failedRecentFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function running(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['running' => []])));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofInboxMembers(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->scopes(['ofInboxMembers' => [$ids]]), $ids));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function revocationBatch(StartProfileKey $key, int $revision): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, int $revision) => $query->scopes(['revocationBatch' => [$key, $revision]]), $key, $revision));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['ofAgent' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function historyOf(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->scopes(['historyOf' => [$agentId]]), $agentId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withSessionTokenDigest(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->scopes(['withSessionTokenDigest' => [$digest]]), $digest));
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
    public function ofSkillGeneration(string $skillGenerationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $skillGenerationId) => $query->whereRelatedKey('skillGeneration', $skillGenerationId), $skillGenerationId));
    }
}

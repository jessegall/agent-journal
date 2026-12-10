<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ChatResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ChatResolverScopes
{
    /**
     * @param  string|list<string>  ...$ids
     */
    public function withQuestionEntries(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->scopes(['withQuestionEntries' => [$ids]]), $ids));
    }

    public function showingSource(RecordIdentity $source): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $source) => $query->scopes(['showingSource' => [$source]]), $source));
    }

    public function holdingRunCard(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['holdingRunCard' => [$runId]]), $runId));
    }

    public function dockingRecord(string $type, string $id): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $type, string $id) => $query->scopes(['dockingRecord' => [
            $type,
            $id,
        ]]), $type, $id));
    }

    public function conversations(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['conversations' => []])));
    }

    public function withoutScriptEditor(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['withoutScriptEditor' => []])));
    }

    public function newestUpTo(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->scopes(['newestUpTo' => [$limit]]), $limit));
    }

    public function oldestUpTo(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->scopes(['oldestUpTo' => [$limit]]), $limit));
    }

    public function forInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->scopes(['forInbox' => [$inboxId]]), $inboxId));
    }

    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['active' => []])));
    }

    public function addressedTo(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->scopes(['addressedTo' => [$members]]), $members));
    }

    public function withExactly(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->scopes(['withExactly' => [$members]]), $members));
    }

    public function namedOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['namedOnIdPage' => [$page]]), $page));
    }

    public function withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->scopes(['withMessagesSentBetween' => [
            $from,
            $until,
        ]]), $from, $until));
    }

    public function forwardingFor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['forwardingFor' => [$actor]]), $actor));
    }

    public function attachedTo(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['attachedTo' => [$actor]]), $actor));
    }

    public function withName(string $name): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->scopes(['withName' => [$name]]), $name));
    }

    public function labelHolding(string $words): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->scopes(['labelHolding' => [$words]]), $words));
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

    public function forDefaultingAgents(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('defaultingAgents', $agentId), $agentId));
    }

    public function forDefaultingUsers(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->whereRelatedKey('defaultingUsers', $userId), $userId));
    }

    public function forDefaultInboxUsers(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->whereRelatedKey('defaultInboxUsers', $userId), $userId));
    }

    public function forDefaultInboxAgents(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('defaultInboxAgents', $agentId), $agentId));
    }
}

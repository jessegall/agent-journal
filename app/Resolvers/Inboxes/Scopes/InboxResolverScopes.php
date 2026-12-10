<?php

declare(strict_types=1);

namespace App\Resolvers\Inboxes\Scopes;

use App\Actors\ActorReference;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Models\Support\JournalBuilder;
use App\Support\IdListPage;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of InboxResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait InboxResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['active' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function addressedTo(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->scopes(['addressedTo' => [$members]]), $members));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withExactly(InboxMemberGroup $members): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, InboxMemberGroup $members) => $query->scopes(['withExactly' => [$members]]), $members));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function namedOnIdPage(IdListPage $page): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, IdListPage $page) => $query->scopes(['namedOnIdPage' => [$page]]), $page));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withMessagesSentBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->scopes(['withMessagesSentBetween' => [$from, $until]]), $from, $until));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forwardingFor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['forwardingFor' => [$actor]]), $actor));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function attachedTo(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['attachedTo' => [$actor]]), $actor));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withName(string $name): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $name) => $query->scopes(['withName' => [$name]]), $name));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function labelHolding(string $words): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $words) => $query->scopes(['labelHolding' => [$words]]), $words));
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
    public function forUser(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->whereRelatedKey('defaultInboxUsers', $userId), $userId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forAgent(string $agentId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentId) => $query->whereRelatedKey('defaultInboxAgents', $agentId), $agentId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of QuestionResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait QuestionResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function involving(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['involving' => [$actor]]), $actor));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function inInboxOf(ActorReference $member): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $member) => $query->scopes(['inInboxOf' => [$member]]), $member));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function targetedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->scopes(['targetedTo' => [$recipient]]), $recipient));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withWaitingAnswer(ActorReference $recipient, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient, int $limit) => $query->scopes(['withWaitingAnswer' => [$recipient, $limit]]), $recipient, $limit));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function unansweredNewestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['unansweredNewestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->scopes(['forInbox' => [$inboxId]]), $inboxId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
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
    public function ofInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->whereRelatedKey('inbox', $inboxId), $inboxId));
    }
}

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
    public function involving(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->involving($actor), $actor));
    }

    public function inInboxOf(ActorReference $member): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $member) => $query->inInboxOf($member), $member));
    }

    public function targetedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->targetedTo($recipient), $recipient));
    }

    public function withWaitingAnswer(ActorReference $recipient, int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient, int $limit) => $query->withWaitingAnswer($recipient, $limit), $recipient, $limit));
    }

    public function unansweredNewestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unansweredNewestFirst()));
    }

    public function forInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->forInbox($inboxId), $inboxId));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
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

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }

    public function ofInbox(string $inboxId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $inboxId) => $query->whereRelatedKey('inbox', $inboxId), $inboxId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
use Domain\Problems\Data\ProblemSubject;

/**
 * The narrowings of ProblemResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProblemResolverScopes
{
    public function ofActiveKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->ofActiveKeys($keys), $keys));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function activeFor(ProblemSubject $subject): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ProblemSubject $subject) => $query->activeFor($subject), $subject));
    }

    public function active(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->active()));
    }

    public function closedAsCleared(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->closedAsCleared()));
    }

    public function closedAsFixed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->closedAsFixed()));
    }

    public function ignoredBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->ignoredBy($owner), $owner));
    }

    public function withIgnoresBy(ActorReference $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $owner) => $query->withIgnoresBy($owner), $owner));
    }

    public function handedTo(ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $recipient) => $query->handedTo($recipient), $recipient));
    }

    public function withMessage(RecordIdentity $message): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, RecordIdentity $message) => $query->withMessage($message), $message));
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
}

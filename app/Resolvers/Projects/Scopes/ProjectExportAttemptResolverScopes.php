<?php

declare(strict_types=1);

namespace App\Resolvers\Projects\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ProjectExportAttemptResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProjectExportAttemptResolverScopes
{
    public function waitingOn(string $codeDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->waitingOn($codeDigest), $codeDigest));
    }

    public function waitingOnCodeOfAnyActor(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->waitingOnCodeOfAnyActor($digest), $digest));
    }

    public function openBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->openBatch()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function reportedWith(string $codeDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->reportedWith($codeDigest), $codeDigest));
    }

    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossActors()));
    }

    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->ownedBy($actor), $actor));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->byActor($actor), $actor));
    }

    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossOwners()));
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

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->updatedSince($moment), $moment));
    }
}

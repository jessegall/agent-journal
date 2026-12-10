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
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->scopes(['waitingOn' => [$codeDigest]]), $codeDigest));
    }

    public function waitingOnCodeOfAnyActor(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->scopes(['waitingOnCodeOfAnyActor' => [$digest]]), $digest));
    }

    public function openBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['openBatch' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function reportedWith(string $codeDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $codeDigest) => $query->scopes(['reportedWith' => [$codeDigest]]), $codeDigest));
    }

    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossActors' => []])));
    }

    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['ownedBy' => [$actor]]), $actor));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['byActor' => [$actor]]), $actor));
    }

    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossOwners' => []])));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

<?php

declare (strict_types=1);
namespace Domain\Sequences\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
/**
 * The narrowings of SequenceRunResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait SequenceRunResolverScopes
{
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }
    public function followedByOrUnassigned(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $actor) => $query->scopes(['followedByOrUnassigned' => [$actor]]), $actor));
    }
    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossActors' => []])));
    }
    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $actor) => $query->scopes(['ownedBy' => [$actor]]), $actor));
    }
    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $actor) => $query->scopes(['byActor' => [$actor]]), $actor));
    }
    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossOwners' => []])));
    }
    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int $number) => $query->scopes(['numberedInJournal' => [$number]]), $number));
    }
    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int|string $reference) => $query->scopes(['withReference' => [$reference]]), $reference));
    }
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
    public function ofSequence(string $sequenceId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $sequenceId) => $query->whereRelatedKey('sequence', $sequenceId), $sequenceId));
    }
    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }
}

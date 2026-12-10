<?php

declare (strict_types=1);
namespace Domain\Documents\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use App\Support\Resolver\Scopes\RefusingClosureScope;
use Carbon\CarbonImmutable;
use Domain\Documents\Models\Document;
/**
 * The narrowings of DocumentResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait DocumentResolverScopes
{
    public function sharedPublished(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['sharedPublished' => []])));
    }
    public function withNumber(int $number): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int $number) => $query->scopes(['withNumber' => [$number]]), $number));
    }
    public function withDraftHeldBy(ActorReference $author): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $author) => $query->scopes(['withDraftHeldBy' => [$author]]), $author));
    }
    public function changedBetween(CarbonImmutable $from, CarbonImmutable $until): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $from, CarbonImmutable $until) => $query->scopes(['changedBetween' => [$from, $until]]), $from, $until));
    }
    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int $number) => $query->scopes(['numberedInJournal' => [$number]]), $number));
    }
    public function withReference(int|string $reference): static
    {
        return $this->within(new RefusingClosureScope(new ClosureScope(static fn(JournalBuilder $query, int|string $reference) => $query->scopes(['withReference' => [$reference]]), $reference), static fn() => Document::missingWithReference($reference)));
    }
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }
    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
    }
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }
}

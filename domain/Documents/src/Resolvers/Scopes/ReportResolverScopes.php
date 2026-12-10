<?php

declare (strict_types=1);
namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use App\Support\Resolver\Scopes\RefusingClosureScope;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Documents\Models\Report;
use Illuminate\Database\Eloquent\Builder;
/**
 * The narrowings of ReportResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ReportResolverScopes
{
    /**
     * @param  string|list<string>  ...$ids
     */
    public function filedShareCards(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, array|string ...$ids) => $query->scopes(['filedShareCards' => [$ids]]), $ids));
    }
    public function openForCaller(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['openForCaller' => []])));
    }
    public function sharedPublished(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['sharedPublished' => []])));
    }
    public function withAnyNumber(array|Builder|Closure $numbers): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, array|Builder|Closure $numbers) => $query->scopes(['withAnyNumber' => [$numbers]]), $numbers));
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
        return $this->within(new RefusingClosureScope(new ClosureScope(static fn(JournalBuilder $query, int|string $reference) => $query->scopes(['withReference' => [$reference]]), $reference), static fn() => Report::missingWithReference($reference)));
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

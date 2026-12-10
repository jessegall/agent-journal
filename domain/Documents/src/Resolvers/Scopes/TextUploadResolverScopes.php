<?php

declare (strict_types=1);
namespace Domain\Documents\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
/**
 * The narrowings of TextUploadResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait TextUploadResolverScopes
{
    public function inProgress(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['inProgress' => []])));
    }
    public function unexpired(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['unexpired' => []])));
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
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

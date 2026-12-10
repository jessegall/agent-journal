<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of SettingsRecordResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait SettingsRecordResolverScopes
{
    public function ownedBy(string $owner): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $owner) => $query->scopes(['ownedBy' => [$owner]]), $owner));
    }

    /**
     * @param  list<string>  $owners
     */
    public function ofOwners(array $owners): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $owners) => $query->scopes(['ofOwners' => [$owners]]), $owners));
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

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

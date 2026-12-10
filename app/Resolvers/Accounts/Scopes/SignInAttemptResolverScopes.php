<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of SignInAttemptResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait SignInAttemptResolverScopes
{
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function unwatched(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->unwatched($limit), $limit));
    }

    public function liveOfDriver(DriverKey $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->liveOfDriver($driver), $driver));
    }

    public function shownNow(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->shownNow()));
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

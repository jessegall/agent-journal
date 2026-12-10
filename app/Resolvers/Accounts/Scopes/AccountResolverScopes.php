<?php

declare(strict_types=1);

namespace App\Resolvers\Accounts\Scopes;

use App\Accounts\Enums\SignInMethod;
use App\Drivers\DriverKey;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of AccountResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait AccountResolverScopes
{
    public function byLabel(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->byLabel()));
    }

    public function ofDriver(DriverKey $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->ofDriver($driver), $driver));
    }

    public function ofDriverAcrossOwners(string $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $driver) => $query->ofDriverAcrossOwners($driver), $driver));
    }

    public function ofDriverOfAccount(string $accountId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->ofDriverOfAccount($accountId), $accountId));
    }

    public function signedInBy(SignInMethod $method): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, SignInMethod $method) => $query->signedInBy($method), $method));
    }

    public function labelled(string $label): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $label) => $query->labelled($label), $label));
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
}

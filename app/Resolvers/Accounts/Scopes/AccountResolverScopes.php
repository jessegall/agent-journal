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
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function byLabel(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['byLabel' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofDriver(DriverKey $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, DriverKey $driver) => $query->scopes(['ofDriver' => [$driver]]), $driver));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofDriverAcrossOwners(string $driver): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $driver) => $query->scopes(['ofDriverAcrossOwners' => [$driver]]), $driver));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofDriverOfAccount(string $accountId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $accountId) => $query->scopes(['ofDriverOfAccount' => [$accountId]]), $accountId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function signedInBy(SignInMethod $method): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, SignInMethod $method) => $query->scopes(['signedInBy' => [$method]]), $method));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function labelled(string $label): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $label) => $query->scopes(['labelled' => [$label]]), $label));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function startDefault(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['startDefault' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

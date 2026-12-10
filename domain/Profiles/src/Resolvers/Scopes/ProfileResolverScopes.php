<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Scopes\ClosureScope;
use App\Support\Resolver\Scopes\RefusingClosureScope;
use Carbon\CarbonImmutable;
use Domain\Profiles\Models\Profile;

/**
 * The narrowings of ProfileResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProfileResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function withKey(StartProfileKey $key): static
    {
        return $this->within(new RefusingClosureScope(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key) => $query->scopes(['withKey' => [$key]]), $key), static fn () => Profile::missingWithKey($key)));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function scriptsEditableBy(StartProfileKey $key, ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, ActorReference $actor) => $query->scopes(['scriptsEditableBy' => [$key, $actor]]), $key, $actor));
    }

    /**
     * @param  list<string>  $keys
     * @return $this
     *
     * @phpstan-return static
     */
    public function withKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->scopes(['withKeys' => [$keys]]), $keys));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function unretired(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['unretired' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['listed' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function listPage(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['listPage' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function inKeyOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['inKeyOrder' => []])));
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

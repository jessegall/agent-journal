<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ProfileResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProfileResolverScopes
{
    public function withKey(StartProfileKey $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key) => $query->withKey($key), $key));
    }

    public function scriptsEditableBy(StartProfileKey $key, ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $key, ActorReference $actor) => $query->scriptsEditableBy($key, $actor), $key, $actor));
    }

    public function withKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $keys) => $query->withKeys($keys), $keys));
    }

    public function unretired(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->unretired()));
    }

    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->listed()));
    }

    public function listPage(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->listPage()));
    }

    public function inKeyOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->inKeyOrder()));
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

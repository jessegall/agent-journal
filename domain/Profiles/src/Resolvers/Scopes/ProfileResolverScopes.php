<?php

declare (strict_types=1);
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
    public function withKey(StartProfileKey $key): static
    {
        return $this->within(new RefusingClosureScope(new ClosureScope(static fn(JournalBuilder $query, StartProfileKey $key) => $query->scopes(['withKey' => [$key]]), $key), static fn() => Profile::missingWithKey($key)));
    }
    public function scriptsEditableBy(StartProfileKey $key, ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, StartProfileKey $key, ActorReference $actor) => $query->scopes(['scriptsEditableBy' => [$key, $actor]]), $key, $actor));
    }
    /**
     * @param  list<string>  $keys
     */
    public function withKeys(array $keys): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, array $keys) => $query->scopes(['withKeys' => [$keys]]), $keys));
    }
    public function unretired(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['unretired' => []])));
    }
    public function listed(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['listed' => []])));
    }
    public function listPage(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['listPage' => []])));
    }
    public function inKeyOrder(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['inKeyOrder' => []])));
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

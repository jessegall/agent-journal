<?php

declare(strict_types=1);

namespace App\Resolvers\Notifications\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of NotificationScopeResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait NotificationScopeResolverScopes
{
    public function pendingMarkAll(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->pendingMarkAll()));
    }

    public function ofRecipient(string $key, ActorReference $recipient): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $key, ActorReference $recipient) => $query->ofRecipient($key, $recipient), $key, $recipient));
    }

    public function ofUsers(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->ofUsers()));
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

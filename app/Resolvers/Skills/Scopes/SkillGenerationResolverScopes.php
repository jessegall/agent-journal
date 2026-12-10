<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Models\Support\JournalBuilder;
use App\Skills\Enums\GenerationStatus;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of SkillGenerationResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait SkillGenerationResolverScopes
{
    public function inState(GenerationStatus $status): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, GenerationStatus $status) => $query->inState($status), $status));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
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

    public function forAgentSession(string $agentSessionId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $agentSessionId) => $query->whereRelatedKey('agentSessions', $agentSessionId), $agentSessionId));
    }
}

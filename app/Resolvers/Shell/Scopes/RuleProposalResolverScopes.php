<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of RuleProposalResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait RuleProposalResolverScopes
{
    public function requestedInProject(string $projectId, ActorReference $author, string $requestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId, ActorReference $author, string $requestId) => $query->scopes(['requestedInProject' => [
            $projectId,
            $author,
            $requestId,
        ]]), $projectId, $author, $requestId));
    }

    public function ofShellRequest(string $requestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $requestId) => $query->scopes(['ofShellRequest' => [$requestId]]), $requestId));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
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

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}

<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ShellRequestResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShellRequestResolverScopes
{
    public function withOperation(string $operation): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $operation) => $query->scopes(['withOperation' => [$operation]]), $operation));
    }

    public function forOperation(string $operation, string $bindingDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $operation, string $bindingDigest) => $query->scopes(['forOperation' => [
            $operation,
            $bindingDigest,
        ]]), $operation, $bindingDigest));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function stillOpen(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['stillOpen' => []])));
    }

    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['byActor' => [$actor]]), $actor));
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

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }

    public function forRuleProposal(string $ruleProposalId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $ruleProposalId) => $query->whereRelatedKey('ruleProposal', $ruleProposalId), $ruleProposalId));
    }
}

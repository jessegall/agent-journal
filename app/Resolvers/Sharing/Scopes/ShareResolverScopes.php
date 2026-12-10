<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Sharing\Support\ShareListSelection;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ShareResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareResolverScopes
{
    public function holdingAuditsPastRetention(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->holdingAuditsPastRetention()));
    }

    public function withMemberOnLink(string $linkId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $linkId) => $query->withMemberOnLink($linkId), $linkId));
    }

    public function expiryBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->expiryBatch()));
    }

    public function proposedNow(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->proposedNow()));
    }

    public function newestProposalsBy(ActorReference $requester): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $requester) => $query->newestProposalsBy($requester), $requester));
    }

    public function grantedByOwner(string $userId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $userId) => $query->grantedByOwner($userId), $userId));
    }

    public function openedByDigest(string $digest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $digest) => $query->openedByDigest($digest), $digest));
    }

    public function listPage(ShareListSelection $filters): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ShareListSelection $filters) => $query->listPage($filters), $filters));
    }

    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->numberedInJournal($number), $number));
    }

    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->withReference($reference), $reference));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->oldestFirst()));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestFirst()));
    }

    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->acrossProjects()));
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

    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }

    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }

    public function ofShareGatewayConfiguration(string $shareGatewayConfigurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayConfigurationId) => $query->whereRelatedKey('shareGatewayConfiguration', $shareGatewayConfigurationId), $shareGatewayConfigurationId));
    }
}

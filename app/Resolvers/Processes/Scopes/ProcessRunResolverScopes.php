<?php

declare (strict_types=1);
namespace App\Resolvers\Processes\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;
/**
 * The narrowings of ProcessRunResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProcessRunResolverScopes
{
    public function holdingRecentlyWrittenSegments(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['holdingRecentlyWrittenSegments' => []])));
    }
    public function holdingOutputNumbered(int $number): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int $number) => $query->scopes(['holdingOutputNumbered' => [$number]]), $number));
    }
    /**
     * @param  string|list<string>  ...$ids
     */
    public function cleaningBatch(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, array|string ...$ids) => $query->scopes(['cleaningBatch' => [$ids]]), $ids));
    }
    /**
     * @param  string|list<string>  ...$ids
     */
    public function anyActorAmong(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, array|string ...$ids) => $query->scopes(['anyActorAmong' => [$ids]]), $ids));
    }
    public function withAllSegments(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['withAllSegments' => []])));
    }
    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }
    public function unfinishedInProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $projectId) => $query->scopes(['unfinishedInProject' => [$projectId]]), $projectId));
    }
    public function lostCandidates(int $limit): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, int $limit) => $query->scopes(['lostCandidates' => [$limit]]), $limit));
    }
    public function terminalOf(string $actorId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $actorId) => $query->scopes(['terminalOf' => [$actorId]]), $actorId));
    }
    public function ofAdmission(string $admissionId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $admissionId) => $query->scopes(['ofAdmission' => [$admissionId]]), $admissionId));
    }
    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossActors' => []])));
    }
    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $actor) => $query->scopes(['ownedBy' => [$actor]]), $actor));
    }
    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, ActorReference $actor) => $query->scopes(['byActor' => [$actor]]), $actor));
    }
    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossOwners' => []])));
    }
    public function acrossProjects(): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query) => $query->scopes(['acrossProjects' => []])));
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
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
    public function ofProject(string $projectId): static
    {
        return $this->within(new ClosureScope(static fn(JournalBuilder $query, string $projectId) => $query->whereRelatedKey('project', $projectId), $projectId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers\Scopes;

use App\Actors\ActorReference;
use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of GithubImportResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait GithubImportResolverScopes
{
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
    public function ofRepository(string $repositoryId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $repositoryId) => $query->scopes(['ofRepository' => [$repositoryId]]), $repositoryId));
    }

    /**
     * @param  string|list<string>  ...$ids
     * @return $this
     *
     * @phpstan-return static
     */
    public function pendingExports(array|string ...$ids): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array|string ...$ids) => $query->scopes(['pendingExports' => [$ids]]), $ids));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function anyCloningWith(string $credentialDigest): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $credentialDigest) => $query->scopes(['anyCloningWith' => [$credentialDigest]]), $credentialDigest));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function acrossActors(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossActors' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ownedBy(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['ownedBy' => [$actor]]), $actor));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function byActor(ActorReference $actor): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, ActorReference $actor) => $query->scopes(['byActor' => [$actor]]), $actor));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function acrossOwners(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['acrossOwners' => []])));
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
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }
}

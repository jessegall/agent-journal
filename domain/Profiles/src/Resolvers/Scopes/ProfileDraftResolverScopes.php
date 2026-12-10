<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers\Scopes;

use App\Models\Support\JournalBuilder;
use App\Sessions\Support\StartProfileKey;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ProfileDraftResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ProfileDraftResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofProfile(StartProfileKey $profile): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, StartProfileKey $profile) => $query->scopes(['ofProfile' => [$profile]]), $profile));
    }

    /**
     * @param  list<string>  $profiles
     * @return $this
     *
     * @phpstan-return static
     */
    public function ofProfiles(array $profiles): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, array $profiles) => $query->scopes(['ofProfiles' => [$profiles]]), $profiles));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function inProfileOrder(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['inProfileOrder' => []])));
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

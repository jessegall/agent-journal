<?php

declare(strict_types=1);

namespace App\Resolvers\Skills\Scopes;

use App\Models\Support\JournalBuilder;
use App\Skills\Dtos\SkillKey;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of SkillResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait SkillResolverScopes
{
    public function visibleIn(string $environment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $environment) => $query->scopes(['visibleIn' => [$environment]]), $environment));
    }

    public function withKey(SkillKey $key): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, SkillKey $key) => $query->scopes(['withKey' => [$key]]), $key));
    }

    public function numberedInJournal(int $number): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $number) => $query->scopes(['numberedInJournal' => [$number]]), $number));
    }

    public function withReference(int|string $reference): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int|string $reference) => $query->scopes(['withReference' => [$reference]]), $reference));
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

    public function ofNumberGroup(string $numberGroupId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $numberGroupId) => $query->whereRelatedKey('numberGroup', $numberGroupId), $numberGroupId));
    }

    public function forSkillRequest(string $skillRequestId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $skillRequestId) => $query->whereRelatedKey('requests', $skillRequestId), $skillRequestId));
    }
}

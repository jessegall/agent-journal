<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ShareGatewayOperationResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareGatewayOperationResolverScopes
{
    public function nextClaimable(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['nextClaimable' => []])));
    }

    public function unfinished(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['unfinished' => []])));
    }

    public function claimedByOtherThan(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['claimedByOtherThan' => [$runId]]), $runId));
    }

    public function oldestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['oldestFirst' => []])));
    }

    public function newestFirst(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestFirst' => []])));
    }

    public function createdBefore(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdBefore' => [$moment]]), $moment));
    }

    public function createdAfter(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['createdAfter' => [$moment]]), $moment));
    }

    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }

    public function ofShareGatewayConfiguration(string $shareGatewayConfigurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayConfigurationId) => $query->whereRelatedKey('shareGatewayConfiguration', $shareGatewayConfigurationId), $shareGatewayConfigurationId));
    }
}

<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;
use Carbon\CarbonImmutable;

/**
 * The narrowings of ShareGatewayConfigurationResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait ShareGatewayConfigurationResolverScopes
{
    public function havingOpenEndpointsOf(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingOpenEndpointsOf($runId), $runId));
    }

    public function havingEndpointsRunningOutside(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->havingEndpointsRunningOutside($runId), $runId));
    }

    public function defaultOtherThan(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->defaultOtherThan($configurationId), $configurationId));
    }

    public function enabled(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->enabled()));
    }

    public function reopenBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->reopenBatch()));
    }

    public function forGateway(string $gatewayKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $gatewayKey) => $query->forGateway($gatewayKey), $gatewayKey));
    }

    public function newestVersion(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->newestVersion()));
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

    public function forShareGatewayOperation(string $shareGatewayOperationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayOperationId) => $query->whereRelatedKey('shareGatewayOperations', $shareGatewayOperationId), $shareGatewayOperationId));
    }

    public function forSharePreview(string $sharePreviewId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $sharePreviewId) => $query->whereRelatedKey('sharePreviews', $sharePreviewId), $sharePreviewId));
    }

    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }
}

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
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function havingOpenEndpointsOf(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['havingOpenEndpointsOf' => [$runId]]), $runId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function havingEndpointsRunningOutside(string $runId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $runId) => $query->scopes(['havingEndpointsRunningOutside' => [$runId]]), $runId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function defaultOtherThan(string $configurationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $configurationId) => $query->scopes(['defaultOtherThan' => [$configurationId]]), $configurationId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function enabled(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['enabled' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function reopenBatch(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['reopenBatch' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forGateway(string $gatewayKey): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $gatewayKey) => $query->scopes(['forGateway' => [$gatewayKey]]), $gatewayKey));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function newestVersion(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['newestVersion' => []])));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function markedDefault(): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query) => $query->scopes(['markedDefault' => []])));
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
    public function updatedSince(CarbonImmutable $moment): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, CarbonImmutable $moment) => $query->scopes(['updatedSince' => [$moment]]), $moment));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forShareGatewayOperation(string $shareGatewayOperationId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareGatewayOperationId) => $query->whereRelatedKey('shareGatewayOperations', $shareGatewayOperationId), $shareGatewayOperationId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forSharePreview(string $sharePreviewId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $sharePreviewId) => $query->whereRelatedKey('sharePreviews', $sharePreviewId), $sharePreviewId));
    }

    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function forShare(string $shareId): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, string $shareId) => $query->whereRelatedKey('shares', $shareId), $shareId));
    }
}

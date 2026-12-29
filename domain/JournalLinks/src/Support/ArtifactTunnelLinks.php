<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Ids;
use Domain\Artifacts\ArtifactLinkFilters;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Artifacts\Contracts\ArtifactsApi;
use Domain\JournalLinks\Contracts\TunnelAddressDependent;
use Override;

/**
 * The links to artifacts that open through the tunnel.
 */
#[RequiresOptionalDomain(ArtifactsDomain::class)]
final readonly class ArtifactTunnelLinks implements TunnelAddressDependent
{
    public function __construct(private ArtifactsApi $artifacts) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function end(): void
    {
        $this->artifacts->endTunnelLinks();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pause(): void
    {
        $this->artifacts->pauseTunnelLinks();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function count(): int
    {
        return count($this->artifacts->findLinks(ArtifactLinkFilters::openThroughTunnel(), new Ids()));
    }
}

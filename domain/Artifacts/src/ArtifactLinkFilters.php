<?php

declare(strict_types=1);

namespace Domain\Artifacts;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use App\Engine\Sharing\Enums\LinkDoor;
use Domain\Artifacts\Models\ArtifactLink;
use Override;

/**
 * Which links of artifacts to read.
 *
 * @extends ResourceFilters<ArtifactLink>
 */
final readonly class ArtifactLinkFilters extends ResourceFilters
{
    /**
     * The most links one read gives, far above the most a journal has open.
     */
    private const int READ_LIMIT = 500;

    /**
     * The links that open through the tunnel.
     */
    public static function openThroughTunnel(): self
    {
        return self::all()->limit(self::READ_LIMIT)->where(static fn (ModelQuery $query): ModelQuery => $query->scopes([
            'open' => [],
            'throughDoor' => [LinkDoor::Tunnel],
        ]));
    }

    /**
     * The one that ends first first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->orderBy('expires_at'));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Sharing\Contracts\OtherLinks;
use Domain\Artifacts\Models\ArtifactLink;
use Override;

/**
 * The links to artifacts, as they count with the other public links.
 */
final readonly class ArtifactOtherLinks implements OtherLinks
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openCount(): int
    {
        return ArtifactLink::query()->open()->count();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function holdsKey(string $digest): bool
    {
        return ArtifactLink::query()->where('secret_digest', $digest)->exists();
    }
}

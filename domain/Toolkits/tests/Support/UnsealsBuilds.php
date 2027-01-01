<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Support;

use Domain\Toolkits\Models\ToolkitBuild;
use Tests\Support\Attributes\WritesRecords;

/**
 * Leaves the built images as a version without seals kept them.
 */
trait UnsealsBuilds
{
    #[WritesRecords('attempts as a version before seals kept them, which no command can make')]
    protected function unsealBuilds(): void
    {
        foreach (ToolkitBuild::query()->published()->get() as $build) {
            $build->attempts()->update(['seal_digest' => null]);
        }
    }
}

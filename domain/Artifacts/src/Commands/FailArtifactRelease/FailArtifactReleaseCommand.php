<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\FailArtifactRelease;

use App\Engine\Bus\Attributes\InternalCommand;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Enums\ReleaseFault;

/**
 * Notes why no frozen copy was made of a version.
 *
 * @extends ArtifactCommand<void>
 */
#[InternalCommand]
final readonly class FailArtifactReleaseCommand extends ArtifactCommand
{
    public function __construct(public string $releaseId, public ReleaseFault $fault) {}
}

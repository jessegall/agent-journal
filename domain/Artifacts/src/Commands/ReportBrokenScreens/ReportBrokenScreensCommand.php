<?php

declare(strict_types=1);

namespace Domain\Artifacts\Commands\ReportBrokenScreens;

use App\Engine\Bus\Attributes\Target;
use Domain\Artifacts\Commands\ArtifactCommand;
use Domain\Artifacts\Data\BrokenScreensData;
use Domain\Artifacts\Models\Artifact;

/**
 * Says that an agent left screens of an artifact that are not shown.
 *
 * @extends ArtifactCommand<void>
 */
final readonly class ReportBrokenScreensCommand extends ArtifactCommand
{
    public function __construct(
        #[Target(Artifact::class)]
        public string $artifactId,
        public BrokenScreensData $data,
    ) {}
}

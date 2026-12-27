<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReceiveBundlePart;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use SensitiveParameter;

/**
 * Receives one bounded part for a reserved project bundle.
 *
 * @extends ProjectCommand<bool>
 */
#[InternalCommand]
final readonly class ReceiveBundlePartCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectBundle::class)]
        public string $bundleId,
        public string $runId,
        public BundleManifestData $manifest,
        public int $part,
        public string $digest,
        #[SensitiveParameter]
        public string $bytes,
    ) {}
}

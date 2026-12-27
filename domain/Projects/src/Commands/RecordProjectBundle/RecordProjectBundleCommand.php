<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RecordProjectBundle;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Dto\PackedPrivateFiles;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Resources\ProjectBundleResource;

/**
 * Records the outcome of packing a requested branch.
 *
 * @extends ProjectCommand<ProjectBundleResource>
 */
#[InternalCommand]
final readonly class RecordProjectBundleCommand extends ProjectCommand
{
    /**
     * @param  string  $projectId
     * @param  string  $bundleId
     * @param  Option<PackedBundle|PackedPrivateFiles>  $packed
     */
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectBundle::class)]
        public string $bundleId,
        public Option $packed = new None(),
    ) {}
}

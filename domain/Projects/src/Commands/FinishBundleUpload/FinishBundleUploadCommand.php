<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\FinishBundleUpload;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;

/**
 * Starts validation of the parts the source says it has finished uploading.
 *
 * @extends ProjectCommand<bool>
 */
#[InternalCommand]
final readonly class FinishBundleUploadCommand extends ProjectCommand
{
    /**
     * @param  string  $projectId
     * @param  string  $bundleId
     * @param  string  $runId
     * @param  bool  $isRefused
     * @param  Option<string>  $reuse
     */
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectBundle::class)]
        public string $bundleId,
        public string $runId,
        public bool $isRefused = false,
        public Option $reuse = new None(),
    ) {}
}

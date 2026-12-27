<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\PublishProjectBundle;

use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;

/**
 * Records that the returned bundle's branch now exists in its owner's repository.
 *
 * @extends ProjectCommand<bool>
 */
#[InternalCommand]
final readonly class PublishProjectBundleCommand extends ProjectCommand
{
    /**
     * @param  string  $projectId
     * @param  string  $bundleId
     * @param  string  $runId
     * @param  string|Option<string>  $commit
     * @param  Option<string>  $digest
     */
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        #[Child(ProjectBundle::class)]
        public string $bundleId,
        public string $runId,
        public string|Option $commit = new None(),
        public Option $digest = new None(),
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\OpenProjectBundle;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\OpenProjectBundleData;
use Domain\Projects\Jobs\PackProjectBundle;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBundle;
use Domain\Projects\Support\BundleAccess;
use Generator;

/**
 * Records a request for the project's branch and schedules server-side preparation when it holds the files.
 */
#[Handles(OpenProjectBundleCommand::class)]
final readonly class OpenProjectBundleHandler extends CommandHandler
{
    public function __construct(private BundleAccess $access) {}

    /**
     * The bundle reserved for the owner and the work of packing those files when the source is on the server.
     *
     * @param  Project  $project
     * @param  OpenProjectBundleData  $data
     * @param  Actor  $actor
     * @return Generator<int, PackProjectBundle, mixed, ProjectBundle>
     */
    public function handle(Project $project, OpenProjectBundleData $data, Actor $actor): Generator
    {
        $this->access->requireOwner($project->asResource(), $actor, $data);

        $bundle = $project->addBundle($data);

        if ($data->source->canPackOnServer()) {
            yield new PackProjectBundle($project->id, $bundle->id);

            foreach ($bundle->extras_bundle_id as $extras) {
                yield new PackProjectBundle($project->id, $extras);
            }
        }

        return $bundle;
    }
}

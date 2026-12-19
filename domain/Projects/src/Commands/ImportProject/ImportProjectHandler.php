<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ImportProject;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Commands\Concerns\ReservesImportVolumes;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Jobs\DockNewProject;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageOperation;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(ImportProjectCommand::class)]
final readonly class ImportProjectHandler extends CommandHandler
{
    use ReservesImportVolumes;

    public function __construct(
        private SharedProjectsFolder $sharedFolder,
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * Creates the project, reserves the volume its files come in, and gives back the work of filling it.
     *
     * @param  Actor  $actor
     * @param  CreateProjectData  $data
     * @return Generator<int, BusMessage, mixed, StorageOperation>
     */
    public function handle(Actor $actor, CreateProjectData $data): Generator
    {
        $project = Project::create($actor, $this->sharedFolder->availability(), $data);

        yield new DockNewProject($project->id);

        return yield from $this->reserveImportVolume($project);
    }
}

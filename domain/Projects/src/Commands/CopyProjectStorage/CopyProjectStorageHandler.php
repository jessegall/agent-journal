<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CopyProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Docker\Contracts\VolumeDiskReader;
use App\Engine\Settings\Contracts\InstallationId;
use Domain\Projects\Jobs\CopyFilesIntoVolume;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\StorageLock;
use Domain\Projects\Models\StorageOperation;
use Generator;
use Illuminate\Container\Attributes\Config;

#[Handles(CopyProjectStorageCommand::class)]
final readonly class CopyProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private VolumeDiskReader $disk,
        private InstallationId $installation,
        #[Config('journal.projects.volume_bytes')]
        private int $neededBytes,
    ) {}

    /**
     * The work that copies the project's current files, done by its job after the commit.
     *
     * @param  CopyProjectStorageCommand  $command
     * @param  Project  $project
     * @return Generator<int, CopyFilesIntoVolume, mixed, StorageOperation>
     */
    public function handle(CopyProjectStorageCommand $command, Project $project): Generator
    {
        $source = $project->checkoutSource();
        $heldLocks = StorageLock::query()->heldNear($source->location, $source->identity)->get()->all();
        $installationId = $this->installation->value();
        $space = $this->disk->space();

        $operation = $project->startCopyOfSource($heldLocks, $installationId, $space, $this->neededBytes);

        yield new CopyFilesIntoVolume($command->projectId, $operation->id);

        return $operation;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateProjectBackup;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectBackup;
use Generator;

#[Handles(CreateProjectBackupCommand::class)]
final readonly class CreateProjectBackupHandler extends CommandHandler
{
    /**
     * The project's new backup, written by its job after the commit.
     *
     * @param  CreateProjectBackupCommand  $command
     * @param  Project  $project
     * @return Generator<int, BackUpProjectStorage, mixed, ProjectBackup>
     */
    public function handle(CreateProjectBackupCommand $command, Project $project): Generator
    {
        $source = $project->assertCheckoutSource();
        $operation = $project->startBackupOf($source);
        $backup = ProjectBackup::create($project, $source, $operation);

        yield new BackUpProjectStorage($command->projectId, $operation->id);

        return $backup;
    }
}

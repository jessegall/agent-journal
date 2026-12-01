<?php

declare(strict_types=1);

namespace App\Projects\Commands\FinishProjectImport;

use App\Bus\Contracts\CommandHandler;
use App\Models\Connections\GitTransferLease;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectImport;
use App\Models\Projects\ProjectImportBinding;
use App\Projects\Enums\ProjectCloneResult;

/**
 * Locks the import and publishes it once: a repeated delivery answers the same project, an outdated attempt changes
 * nothing, and only a published clone makes the project and its environment, in one transaction. It makes no agent:
 * the owner starts one in the project.
 */
final readonly class FinishProjectImportHandler implements CommandHandler
{
    private const string DISCONNECTED_DURING_CLONE = 'The account was disconnected while its repository was cloned;'
        .' connect it and try again.';

    public function handle(FinishProjectImportCommand $command): string|null
    {
        $import = ProjectImport::findLockedById($command->importId);

        if ($import->isReady()) {
            return $import->project_id;
        }

        if ($command->attempt !== $import->attempt || $command->result === ProjectCloneResult::Stale) {
            return null;
        }

        if ($command->result !== ProjectCloneResult::Published) {
            $import->recordFailure($command->result->failureText());

            return null;
        }

        $isBound = ProjectImportBinding::findOfImport($import->id) !== [];

        if ($isBound && ! GitTransferLease::isPublishingPermitted($import->id, $import->attempt)) {
            $import->recordFailure(self::DISCONNECTED_DURING_CLONE);

            return null;
        }

        $project = Project::create("import-{$import->id}", $import->label);
        $environment = Environment::createForDefault($project);
        $import->finish($project, $environment);

        return $project->id;
    }
}

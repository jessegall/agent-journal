<?php

declare(strict_types=1);

namespace App\Projects\Commands\FinishProjectImport;

use App\Actors\Contracts\ActorProvisioning;
use App\Bus\Contracts\CommandHandler;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectImport;
use App\Projects\Enums\ProjectCloneResult;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Values\ProjectWorkspace;
use App\Support\ActorReference;

/**
 * Locks the import and publishes it once: a delivery repeated after publication answers the same project, an
 * obsolete attempt changes nothing, and only a published clone makes a project, its default environment and its main
 * agent with its desk, in the same transaction.
 */
final readonly class FinishProjectImportHandler implements CommandHandler
{
    private const string MAIN_AGENT_PROFILE = 'main-agent';

    public function __construct(private ActorProvisioning $desks) {}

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

        $project = Project::create("import-{$import->id}", $import->label);
        $environment = Environment::createForDefault($project);
        $import->finish($project, $environment);

        $main = Agent::create("{$project->label} main agent", self::MAIN_AGENT_PROFILE, new ProjectWorkspace(
            $project->id,
            $environment->id,
            ProjectSourceType::Import,
            $import->id,
            WorkspaceMode::Direct,
        ));

        $this->desks->provision(ActorReference::of($main), $main->name);

        return $project->id;
    }
}

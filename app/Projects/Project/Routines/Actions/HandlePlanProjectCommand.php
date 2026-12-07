<?php

declare(strict_types=1);

namespace App\Projects\Project\Routines\Actions;

use App\Bus\Routines\ActionResult;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Dtos\Mount;
use App\Drivers\AgentContainerAddress;
use App\Drivers\Routines\Data\StoredContainerStart;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Project\ProjectExportCatalogue;
use App\Projects\Project\ProjectFolderService;
use App\Projects\Project\Routines\Actions\Data\PlanProjectCommand;
use App\Projects\Project\Routines\Data\ProjectCommandInput;
use App\Projects\Project\Routines\Data\ProjectCommandPlan;
use App\Projects\Project\Routines\ProjectContainerEnvironment;

final readonly class HandlePlanProjectCommand
{
    private const string CLONE_MOUNT = '/export';

    public function __construct(private ProjectExportCatalogue $exports, private AgentContainerAddress $address) {}

    public function run(PlanProjectCommand $action): ActionResult
    {
        $command = $action->command;
        $failure = RoutineActionFailed::withCode('project_export_unavailable');
        $export = $this->exports->find($command->exportId)->getOrThrow($failure);
        $start = $this->describe($command, $export);
        $stored = StoredContainerStart::fromTransport($start, null);
        $plan = ProjectCommandPlan::from(['command' => $command, 'start' => $stored]);

        return ActionResult::returned($plan);
    }

    private function describe(ProjectCommandInput $command, ProjectExport $export): ContainerStart
    {
        $operation = $command->operationId;
        $name = 'journal-project-manager-'.strtolower($operation);
        $isClone = $command->isClone();
        $target = $isClone ? self::CLONE_MOUNT : $export->hostPath;
        $hosts = $isClone ? $this->address->hosts() : [];
        $mount = new Mount($export->daemonPath, $target, false);
        $arguments = $this->arguments($command);

        $labels = [
            ProjectContainerEnvironment::ROOT => $target,
            ProjectContainerEnvironment::OPERATION => $operation,
        ];

        if ($command->credentialGeneration !== null) {
            $labels[ProjectContainerEnvironment::GENERATION] = $command->credentialGeneration;
        }

        return new ContainerStart(
            image: ProjectFolderService::PROJECT_IMAGE,
            name: $name,
            command: $arguments,
            hosts: $hosts,
            mounts: [$mount],
            labels: $labels,
        );
    }

    /**
     * @return list<string>
     */
    private function arguments(ProjectCommandInput $command): array
    {
        $folder = ProjectFolderService::PROJECT_SCRIPT_FOLDER;
        $operation = $command->operationId;

        if ($command->isClone()) {
            return [
                "{$folder}/clone.php",
                $operation,
            ];
        }

        return [
            "{$folder}/observe.php",
            $operation,
            $command->relativePath,
        ];
    }
}

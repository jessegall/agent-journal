<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\RecordedContents;
use Illuminate\Container\Container;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_delete')]
#[Policy(Project::class, Authorize::Delete)]
#[Description('projects.mcp.tools.delete.description')]
final class DeleteProjectTool extends CommandTool
{
    protected string $command = DeleteProjectCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()
                ->description(__('projects.mcp.tools.delete.project.description'))
                ->required(),
        ];
    }

    /**
     * Has the project's volumes inspected, so a call refused as they were not read lately succeeds when tried again.
     */
    #[Override]
    protected function withdraw(Command $command): void
    {
        if (! $command instanceof DeleteProjectCommand) {
            return;
        }

        $recorded = Container::getInstance()->make(RecordedContents::class);

        foreach (Project::findById($command->projectId) as $project) {
            foreach ($project->allVolumeStorages() as $storage) {
                $recorded->inspectWhenDue($storage);
            }
        }
    }
}

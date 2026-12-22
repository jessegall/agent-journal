<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\ChangeProjectDocker\ChangeProjectDockerCommand;
use Domain\Projects\Enums\DockerAction;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_docker')]
#[Policy(Project::class, Authorize::Update)]
#[UseWords('projects.mcp.tools.docker.done')]
#[Description('projects.mcp.tools.docker.description')]
final class ChangeProjectDockerTool extends CommandTool
{
    protected string $command = ChangeProjectDockerCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()
                ->description(__('projects.mcp.tools.docker.project.description'))
                ->required(),
            'action' => $schema->string()
                ->enum(array_column(DockerAction::cases(), 'value'))
                ->description(__('projects.mcp.tools.docker.action.description'))
                ->required(),
        ];
    }
}

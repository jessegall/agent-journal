<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_delete')]
#[Description('projects.mcp.tools.delete.description')]
#[Policy(Project::class, Authorize::Delete)]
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
}

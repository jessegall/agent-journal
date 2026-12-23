<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Models\Project;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_update')]
#[Description('projects.mcp.tools.update.description')]
#[Policy(Project::class, Authorize::Update)]
final class UpdateProjectTool extends CommandTool
{
    protected string $command = UpdateProjectCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()
                ->description(__('projects.mcp.tools.update.project.description'))
                ->required(),
            'name' => $schema->string()->description(__('projects.mcp.tools.update.name.description')),
            'shortName' => $schema->string()->description(__('projects.mcp.tools.update.short_name.description')),
            'folder' => $schema->string()->description(__('projects.mcp.tools.update.folder.description')),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('projects.mcp.tools.update.description')]
final class UpdateProjectTool extends CommandTool
{
    protected string $name = 'projects_update';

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
            'folder' => $schema->string()->description(__('projects.mcp.tools.update.folder.description')),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('projects.mcp.tools.delete.description')]
final class DeleteProjectTool extends CommandTool
{
    protected string $name = 'projects_delete';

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

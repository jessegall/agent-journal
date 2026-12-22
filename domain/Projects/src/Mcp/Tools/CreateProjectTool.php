<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('projects_create')]
#[Description('projects.mcp.tools.create.description')]
final class CreateProjectTool extends CommandTool
{
    protected string $command = CreateProjectCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description(__('projects.mcp.tools.create.name.description'))->required(),
            'folder' => $schema->string()->description(__('projects.mcp.tools.create.folder.description')),
            'remote' => $schema->string()->description(__('projects.mcp.tools.create.remote.description')),
            'branch' => $schema->string()->description(__('projects.mcp.tools.create.branch.description')),
        ];
    }
}

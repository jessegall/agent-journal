<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a project; what is left out stays.')]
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
            'project' => $schema->string()->description('The id of the project.')->required(),
            'name' => $schema->string()->description('The project\'s name.'),
            'folder' => $schema->string()->description('The full path of its folder on the host.'),
        ];
    }
}

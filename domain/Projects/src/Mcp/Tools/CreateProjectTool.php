<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a project with the next project number.')]
final class CreateProjectTool extends CommandTool
{
    protected string $name = 'projects_create';

    protected string $command = CreateProjectCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The project\'s name.')->required(),
            'folder' => $schema->string()->description('The full path of its folder on the host.')->required(),
        ];
    }
}

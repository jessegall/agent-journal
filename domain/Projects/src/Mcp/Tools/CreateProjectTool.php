<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a project with the next project number.')]
final class CreateProjectTool extends CommandTool
{
    protected string $name = 'projects_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('The project\'s name.')->required(),
            'folder' => $schema->string()->description('The full path of its folder on the host.')->required(),
        ];
    }

    /**
     * Builds the command that creates the project.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $name = $request->string('name')->toString();
        $folder = $request->string('folder')->toString();
        $data = CreateProjectData::validateAndCreate(['name' => $name, 'folder' => $folder]);

        return new CreateProjectCommand($actor->getKey(), $data);
    }
}

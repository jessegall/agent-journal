<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\UpdateProject\UpdateProjectCommand;
use Domain\Projects\Data\UpdateProjectData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a project; what is left out stays.')]
final class UpdateProjectTool extends CommandTool
{
    protected string $name = 'projects_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('The id of the project.')->required(),
            'name' => $schema->string()->description('The project\'s name.'),
            'folder' => $schema->string()->description('The full path of its folder on the host.'),
        ];
    }

    /**
     * Builds the command that updates the project.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['name', 'folder']);
        $data = UpdateProjectData::validateAndCreate($changes);

        return new UpdateProjectCommand($actor->getKey(), $request->string('project')->toString(), $data);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a project.')]
final class DeleteProjectTool extends CommandTool
{
    protected string $name = 'projects_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project' => $schema->string()->description('The id of the project.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the project.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteProjectCommand($actor->getKey(), $request->string('project')->toString());
    }
}

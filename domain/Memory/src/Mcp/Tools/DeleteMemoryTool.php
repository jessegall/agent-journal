<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a memory.')]
final class DeleteMemoryTool extends CommandTool
{
    protected string $name = 'memories_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description('The id of the memory.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the memory.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteMemoryCommand($actor->getKey(), $request->string('memory')->toString());
    }
}

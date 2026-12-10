<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Mcp\CommandTool;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a memory.')]
final class DeleteMemoryTool extends CommandTool
{
    protected string $name = 'memories_delete';

    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description('The id of the memory.')->required(),
        ];
    }

    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteMemoryCommand($actor->getKey(), $request->string('memory')->toString());
    }
}

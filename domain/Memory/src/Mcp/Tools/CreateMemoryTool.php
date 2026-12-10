<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Domain\Memory\Data\CreateMemoryData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a memory with the next memory number.')]
final class CreateMemoryTool extends CommandTool
{
    protected string $name = 'memories_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('What to keep, in one or two plain sentences.')->required(),
            'weight' => $schema->integer()->description('How long it lasts, from 0 to 9.')->required(),
        ];
    }

    /**
     * Builds the command that creates the memory.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $text = $request->string('text')->toString();
        $weight = $request->integer('weight');
        $data = CreateMemoryData::validateAndCreate(['text' => $text, 'weight' => $weight]);

        return new CreateMemoryCommand($actor->getKey(), $data);
    }
}

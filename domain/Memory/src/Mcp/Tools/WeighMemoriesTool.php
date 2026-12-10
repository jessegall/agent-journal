<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\MemoryStore;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Gives several of your memories a new weight each, from 0 to 9. A memory at 0 fades at the next compaction.')]
final class WeighMemoriesTool extends CommandTool
{
    protected string $name = 'memory_weigh';

    public function __construct(private readonly MemoryStore $memories) {}

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        $weighed = $schema->object([
            'number' => $schema->integer()->description('The number of the memory.')->required(),
            'weight' => $schema->integer()->description('The new weight, from 0 to 9.')->required(),
        ]);

        return [
            'memories' => $schema->array()->items($weighed)->description('The memories to weigh, each with its new weight.')->required(),
        ];
    }

    /**
     * Builds the command that weighs the memories.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $weights = [];

        foreach ($request->array('memories') as $weighed) {
            $weights[$this->memories->idOfNumber((int) $weighed['number'])] = (int) $weighed['weight'];
        }

        $data = WeighMemoriesData::validateAndCreate(['weights' => $weights]);

        return new WeighMemoriesCommand($actor->getKey(), array_keys($weights), $data);
    }
}

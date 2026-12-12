<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\Option;

#[Description('Gives several of your memories a new weight each, from 0 to 9. A memory at 0 fades at the next compaction.')]
final class WeighMemoriesTool extends CommandTool
{
    protected string $name = 'memory_weigh';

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
            'memories' => $schema->array()
                ->items($weighed)
                ->description('The memories to weigh, each with its new weight.')
                ->required(),
        ];
    }

    /**
     * Builds the command that weighs the memories.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $memories = $request->array('memories');
        $numbers = array_values(array_map(static fn (array $weighed): int => (int) $weighed['number'], $memories));
        $idsByNumber = Memory::query()->withNumbers($numbers)->pluck('id', 'number')->all();
        $weights = [];

        foreach ($memories as $weighed) {
            $number = (int) $weighed['number'];

            $memoryId = Option::fromArraysValue($idsByNumber, $number)->getOrThrow(
                new ModelNotFoundException()->setModel(Memory::class, [$number]),
            );

            $weights[$memoryId] = (int) $weighed['weight'];
        }

        $data = WeighMemoriesData::validateAndCreate(['weights' => $weights]);

        return new WeighMemoriesCommand($actor->getKey(), array_keys($weights), $data);
    }
}

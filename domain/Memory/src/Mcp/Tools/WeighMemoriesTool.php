<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('memory.mcp.tools.weigh_memories.description')]
final class WeighMemoriesTool extends CommandTool
{
    protected string $name = 'memory_weigh';

    protected string $command = WeighMemoriesCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $weighed = $schema->object([
            'number' => $schema->integer()->description(__('memory.mcp.tools.weigh_memories.number.description'))->required(),
            'weight' => $schema->integer()->description(__('memory.mcp.tools.weigh_memories.weight.description'))->required(),
        ]);

        return [
            'memories' => $schema->array()
                ->items($weighed)
                ->description(__('memory.mcp.tools.weigh_memories.memories.description'))
                ->required(),
        ];
    }

    /**
     * Builds the command that weighs the memories.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $data = WeighMemoriesData::from($request);
        $idsByNumber = Memory::query()->withNumbers($data->numbers())->pluck('id', 'number')->all();
        $unknown = array_values(array_diff($data->numbers(), array_keys($idsByNumber)));

        if ($unknown !== []) {
            throw new ModelNotFoundException()->setModel(Memory::class, $unknown);
        }

        return new WeighMemoriesCommand(array_values($idsByNumber), $data);
    }
}

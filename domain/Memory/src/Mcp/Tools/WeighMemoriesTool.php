<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Command;
use App\Mcp\Attributes\AlwaysLoaded;
use App\Mcp\Attributes\SafeWithOutsiders;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Data\WeighMemoriesData;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[AlwaysLoaded]
#[SafeWithOutsiders]
#[Name('memory_weigh')]
#[Policy(Memory::class, Authorize::Update)]
#[UseWords('memory.mcp.tools.weigh_memories.done')]
#[Description('memory.mcp.tools.weigh_memories.description')]
final class WeighMemoriesTool extends CommandTool
{
    protected string $command = WeighMemoriesCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        $weighed = $schema->object([
            'memory' => $schema->string()
                ->description(__('memory.mcp.tools.weigh_memories.memory.description'))
                ->required(),
            'weight' => $schema->integer()
                ->description(__('memory.mcp.tools.weigh_memories.weight.description'))
                ->required(),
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

        return new WeighMemoriesCommand($data->memoryIds(), $data);
    }
}

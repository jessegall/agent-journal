<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Enums\MemoryWeightLimit;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('memories_weigh')]
#[DispatchesCommand(WeighMemoriesCommand::class)]
#[Description('Weigh your memories again in one call, each id with a weight from 0 to 10; a memory at 0 is removed at the next compaction.')]
final class WeighMemoriesTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        $weight = $schema->object([
            'id' => $this->recordIdArgument($schema),
            'weight' => $schema->integer()->min(MemoryWeightLimit::Forgotten->value)->max(MemoryWeightLimit::Heaviest->value)->required(),
        ]);

        return [
            'weights' => $schema->array()->items($weight)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): WeighMemoriesCommand
    {
        return new WeighMemoriesCommand($arguments->valueList('weights', MemoryWeight::class));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandReply = $replied->get();

        return ToolResult::succeeded(['weighed' => $commandReply]);
    }
}

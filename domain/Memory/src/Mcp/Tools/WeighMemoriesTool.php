<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Data\ToolResult;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Mcp\Tools\JournalWriteTool;
use Domain\Memory\Commands\WeighMemories\WeighMemoriesCommand;
use Domain\Memory\Dtos\MemoryWeight;
use Domain\Memory\Models\Memory;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[VisibleToProfiles(DiscoveryProfile::Agent, DiscoveryProfile::WritingSubagent)]
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('memories_weigh')]
#[Dispatches(WeighMemoriesCommand::class)]
#[Description('Weigh your memories again in one call, each id with a weight from 0 to 10; a memory at 0 is removed at the next compaction.')]
final class WeighMemoriesTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        $weight = $schema->object([
            'id' => $this->recordIdArgument($schema),
            'weight' => $schema->integer()->min(Memory::FORGOTTEN)->max(Memory::HEAVIEST)->required(),
        ]);

        return [
            'weights' => $schema->array()->items($weight)->required(),
        ];
    }

    protected function command(ToolArguments $arguments): WeighMemoriesCommand
    {
        return new WeighMemoriesCommand($arguments->valueList('weights', MemoryWeight::class));
    }

    protected function present(mixed $commandReply): ToolResult
    {
        return ToolResult::succeeded(['weighed' => $commandReply]);
    }
}

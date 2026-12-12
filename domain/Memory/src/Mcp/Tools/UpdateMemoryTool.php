<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Memory\Commands\UpdateMemory\UpdateMemoryCommand;
use Domain\Memory\Enums\MemoryStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a memory; what is left out stays.')]
final class UpdateMemoryTool extends CommandTool
{
    protected string $name = 'memories_update';

    protected string $command = UpdateMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description('The id of the memory.')->required(),
            'text' => $schema->string()->description('What to keep, in one or two plain sentences.'),
            'weight' => $schema->integer()->description('How long it lasts, from 0 to 9.'),
            'status' => $schema->string()->enum(MemoryStatus::class)->description('The new status.'),
        ];
    }
}

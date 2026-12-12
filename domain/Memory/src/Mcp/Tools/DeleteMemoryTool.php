<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Memory\Commands\DeleteMemory\DeleteMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes a memory.')]
final class DeleteMemoryTool extends CommandTool
{
    protected string $name = 'memories_delete';

    protected string $command = DeleteMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'memory' => $schema->string()->description('The id of the memory.')->required(),
        ];
    }
}

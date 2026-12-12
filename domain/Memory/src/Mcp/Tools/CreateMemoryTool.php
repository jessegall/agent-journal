<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Memory\Commands\CreateMemory\CreateMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a memory with the next memory number.')]
final class CreateMemoryTool extends CommandTool
{
    protected string $name = 'memories_create';

    protected string $command = CreateMemoryCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('What to keep, in one or two plain sentences.')->required(),
            'weight' => $schema->integer()->description('How long it lasts, from 0 to 9.')->required(),
        ];
    }
}

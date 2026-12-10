<?php

declare(strict_types=1);

namespace Domain\Memory\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Domain\Memory\Commands\EditMemory\EditMemoryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('memories_edit')]
#[DispatchesCommand(EditMemoryCommand::class)]
#[Description('Edit your memory at the revision you read.')]
final class EditMemoryTool extends MemoryWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'memory_id' => $this->recordIdArgument($schema),
            'expected_revision' => $schema->integer()->min(1)->required(),
            'text' => $schema->string(),
            'weight' => $this->wholeNumberArgument($schema, 10),
        ];
    }

    protected function command(ToolArgumentSet $arguments): EditMemoryCommand
    {
        $memoryId = $arguments->ulid('memory_id');
        $expectedRevision = $arguments->positiveInteger('expected_revision');
        $text = $arguments->optionalString('text');
        $weight = $arguments->optionalWholeNumber('weight');

        return new EditMemoryCommand(
            $memoryId,
            $expectedRevision,
            $text,
            $weight,
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Assignments\Commands\Unassign\UnassignCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive]
#[Name('records_unassign')]
#[DispatchesCommand(UnassignCommand::class)]
#[Description('Release a record from its current holder using the assignment reference you read.')]
final class UnassignRecordTool extends AssignmentWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->recordSchema($schema),
            'expected_assignment' => $this->expectedSchema($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): UnassignCommand
    {
        return new UnassignCommand($this->expected($arguments), $this->record($arguments));
    }
}

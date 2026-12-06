<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Assignments\Commands\UnassignRecord\UnassignRecordCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive]
#[Name('records_unassign')]
#[DispatchesCommand(UnassignRecordCommand::class)]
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

    protected function command(ToolArgumentSet $arguments): UnassignRecordCommand
    {
        return new UnassignRecordCommand($this->record($arguments), $this->expected($arguments));
    }
}

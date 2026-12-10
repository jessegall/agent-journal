<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Assignments\Commands\Reassign\ReassignCommand;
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
#[Name('records_reassign')]
#[DispatchesCommand(ReassignCommand::class)]
#[Description('Move a record to another recipient using the assignment reference you read.')]
final class ReassignRecordTool extends AssignmentWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->recordSchema($schema),
            'expected_assignment' => $this->expectedSchema($schema),
            'recipient' => $this->assigneeSchema($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): ReassignCommand
    {
        $record = $this->record($arguments);
        $expected = $this->expected($arguments);
        $recipient = $this->recipient($arguments);

        return new ReassignCommand($expected, $recipient, $record);
    }
}

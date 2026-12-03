<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Assignments\Commands\ReassignRecord\ReassignRecordCommand;
use App\Bus\Attributes\Dispatches;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive]
#[Name('assignments_reassign')]
#[Dispatches(ReassignRecordCommand::class)]
#[VisibleToProfiles(DiscoveryProfile::Agent)]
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

    protected function command(ToolArguments $arguments): ReassignRecordCommand
    {
        $record = $this->record($arguments);
        $expected = $this->expected($arguments);
        $recipient = $this->recipient($arguments);

        return new ReassignRecordCommand(
            $record,
            $expected,
            $recipient,
        );
    }
}

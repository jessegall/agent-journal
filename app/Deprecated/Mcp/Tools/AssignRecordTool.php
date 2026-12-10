<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Assignments\Commands\Assign\AssignCommand;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use App\Deprecated\Mcp\Tools\AssignmentWriteTool;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('records_assign')]
#[DispatchesCommand(AssignCommand::class)]
#[Description('Give an unheld record to an eligible recipient, or confirm that they already hold it.')]
final class AssignRecordTool extends AssignmentWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            ...$this->recordSchema($schema),
            'recipient' => $this->assigneeSchema($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): AssignCommand
    {
        return new AssignCommand($this->recipient($arguments), $this->record($arguments));
    }
}

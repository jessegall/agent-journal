<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Reminders\Commands\FinishReminder\FinishReminderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('reminders_finish')]
#[DispatchesCommand(FinishReminderCommand::class)]
#[Description('Mark one of your open reminders done.')]
final class FinishReminderTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return ['reminder_id' => $schema->string()->required()];
    }

    protected function command(ToolArgumentSet $arguments): FinishReminderCommand
    {
        return new FinishReminderCommand($arguments->ulid('reminder_id'));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['finished' => true]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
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
#[Name('reminders_create')]
#[DispatchesCommand(CreateReminderCommand::class)]
#[Description('Make a reminder for yourself: what to do, and the date and time it is due.')]
final class CreateReminderTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->required(),
            'due_at' => $schema->string()
                ->description('The date and time it is due, such as 2026-11-24 09:00')
                ->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): CreateReminderCommand
    {
        return new CreateReminderCommand($arguments->text('title'), $arguments->text('due_at'));
    }

    /**
     * @param  Option<mixed>  $replied
     */
    protected function present(Option $replied): ToolResult
    {
        $commandReply = $replied->get();

        return ToolResult::succeeded(['reminder_id' => $commandReply]);
    }
}

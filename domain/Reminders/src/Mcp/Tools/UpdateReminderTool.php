<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Enums\ReminderStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('reminders_update')]
#[Description('reminders.mcp.tools.update.description')]
final class UpdateReminderTool extends CommandTool
{
    protected string $command = UpdateReminderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'reminder' => $schema->string()
                ->description(__('reminders.mcp.tools.update.reminder.description'))
                ->required(),
            'title' => $schema->string()->description(__('reminders.mcp.tools.update.title.description')),
            'due_at' => $schema->string()->description(__('reminders.mcp.tools.update.due_at.description')),
            'status' => $schema->string()
                ->enum(ReminderStatus::class)
                ->description(__('reminders.mcp.tools.update.status.description')),
        ];
    }
}

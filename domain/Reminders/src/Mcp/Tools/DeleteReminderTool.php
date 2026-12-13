<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('reminders.mcp.tools.delete.description')]
final class DeleteReminderTool extends CommandTool
{
    protected string $name = 'reminders_delete';

    protected string $command = DeleteReminderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'reminder' => $schema->string()->description(__('reminders.mcp.tools.delete.reminder.description'))->required(),
        ];
    }
}

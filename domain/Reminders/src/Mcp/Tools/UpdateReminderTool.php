<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Enums\ReminderStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a reminder; what is left out stays.')]
final class UpdateReminderTool extends CommandTool
{
    protected string $name = 'reminders_update';

    protected string $command = UpdateReminderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'reminder' => $schema->string()->description('The id of the reminder.')->required(),
            'title' => $schema->string()->description('What to do, in one line.'),
            'due_at' => $schema->string()->description('When it is due, as an ISO 8601 time.'),
            'status' => $schema->string()->enum(ReminderStatus::class)->description('The new status.'),
        ];
    }
}

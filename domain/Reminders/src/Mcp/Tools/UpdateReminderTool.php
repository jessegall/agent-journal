<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Reminders\Commands\UpdateReminder\UpdateReminderCommand;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Enums\ReminderStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a reminder; what is left out stays.')]
final class UpdateReminderTool extends CommandTool
{
    protected string $name = 'reminders_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'reminder' => $schema->string()->description('The id of the reminder.')->required(),
            'title' => $schema->string()->description('What to do, in one line.'),
            'due_at' => $schema->string()->description('When it is due, as an ISO 8601 time.'),
            'status' => $schema->string()->enum(ReminderStatus::class)->description('The new status.'),
        ];
    }

    /**
     * Builds the command that updates the reminder.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'due_at', 'status']);
        $data = UpdateReminderData::validateAndCreate($changes);

        return new UpdateReminderCommand($actor->getKey(), $request->string('reminder')->toString(), $data);
    }
}

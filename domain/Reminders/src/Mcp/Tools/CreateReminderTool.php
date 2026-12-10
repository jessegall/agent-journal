<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Domain\Reminders\Data\CreateReminderData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a reminder with the next reminder number.')]
final class CreateReminderTool extends CommandTool
{
    protected string $name = 'reminders_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What to do, in one line.')->required(),
            'due_at' => $schema->string()->description('When it is due, as an ISO 8601 time.')->required(),
        ];
    }

    /**
     * Builds the command that creates the reminder.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $dueAt = $request->string('due_at')->toString();
        $data = CreateReminderData::validateAndCreate(['title' => $title, 'dueAt' => $dueAt]);

        return new CreateReminderCommand($actor->getKey(), $data);
    }
}

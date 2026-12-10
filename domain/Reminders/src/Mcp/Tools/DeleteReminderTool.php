<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Reminders\Commands\DeleteReminder\DeleteReminderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a reminder.')]
final class DeleteReminderTool extends CommandTool
{
    protected string $name = 'reminders_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'reminder' => $schema->string()->description('The id of the reminder.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the reminder.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteReminderCommand($actor->getKey(), $request->string('reminder')->toString());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a reminder with the next reminder number.')]
final class CreateReminderTool extends CommandTool
{
    protected string $name = 'reminders_create';

    protected string $command = CreateReminderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What to do, in one line.')->required(),
            'due_at' => $schema->string()->description('When it is due, as an ISO 8601 time.')->required(),
        ];
    }
}

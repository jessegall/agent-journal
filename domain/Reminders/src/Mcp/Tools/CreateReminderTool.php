<?php

declare(strict_types=1);

namespace Domain\Reminders\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Reminders\Commands\CreateReminder\CreateReminderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('reminders_create')]
#[Description('reminders.mcp.tools.create.description')]
final class CreateReminderTool extends CommandTool
{
    protected string $command = CreateReminderCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('reminders.mcp.tools.create.title.description'))->required(),
            'due_at' => $schema->string()->description(__('reminders.mcp.tools.create.due_at.description'))->required(),
        ];
    }
}

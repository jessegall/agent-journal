<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('notifications_create')]
#[Description('notifications.mcp.tools.create.description')]
final class CreateNotificationTool extends CommandTool
{
    protected string $command = CreateNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()
                ->description(__('notifications.mcp.tools.create.title.description'))
                ->required(),
            'text' => $schema->string()->description(__('notifications.mcp.tools.create.text.description'))->required(),
            'recipient' => $schema->string()
                ->description(__('notifications.mcp.tools.create.recipient.description'))
                ->required(),
        ];
    }
}

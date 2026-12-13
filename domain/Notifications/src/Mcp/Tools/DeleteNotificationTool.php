<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('notifications.mcp.tools.delete.description')]
final class DeleteNotificationTool extends CommandTool
{
    protected string $name = 'notifications_delete';

    protected string $command = DeleteNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()->description(__('notifications.mcp.tools.delete.notification.description'))->required(),
        ];
    }
}

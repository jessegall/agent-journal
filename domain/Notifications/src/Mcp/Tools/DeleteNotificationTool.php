<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Domain\Notifications\Models\Notification;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('notifications_delete')]
#[Policy(Notification::class, Authorize::Delete)]
#[Description('notifications.mcp.tools.delete.description')]
final class DeleteNotificationTool extends CommandTool
{
    protected string $command = DeleteNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()
                ->description(__('notifications.mcp.tools.delete.notification.description'))
                ->required(),
        ];
    }
}

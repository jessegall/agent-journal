<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;
use Domain\Notifications\Models\Notification;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('notifications_update')]
#[Policy(Notification::class, Authorize::Update)]
#[Description('notifications.mcp.tools.update.description')]
final class UpdateNotificationTool extends CommandTool
{
    protected string $command = UpdateNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'notifications' => $schema->array()
                ->items($schema->string())
                ->description(__('notifications.mcp.tools.update.notifications.description'))
                ->required(),
            'title' => $schema->string()->description(__('notifications.mcp.tools.update.title.description')),
            'text' => $schema->string()->description(__('notifications.mcp.tools.update.text.description')),
            'recipient' => $schema->string()->description(__('notifications.mcp.tools.update.recipient.description')),
            'status' => $schema->string()
                ->enum(NotificationStatus::class)
                ->description(__('notifications.mcp.tools.update.status.description')),
        ];
    }
}

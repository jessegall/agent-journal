<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('notifications.mcp.tools.update.description')]
final class UpdateNotificationTool extends CommandTool
{
    protected string $name = 'notifications_update';

    protected string $command = UpdateNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'notifications' => $schema->array()->items($schema->string())->description(__('notifications.mcp.tools.update.notifications.description'))->required(),
            'title' => $schema->string()->description(__('notifications.mcp.tools.update.title.description')),
            'text' => $schema->string()->description(__('notifications.mcp.tools.update.text.description')),
            'recipient' => $schema->string()->description(__('notifications.mcp.tools.update.recipient.description')),
            'status' => $schema->string()->enum(NotificationStatus::class)->description(__('notifications.mcp.tools.update.status.description')),
        ];
    }
}

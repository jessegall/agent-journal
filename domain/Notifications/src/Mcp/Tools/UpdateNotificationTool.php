<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Enums\NotificationStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a notification; what is left out stays.')]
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
            'notification' => $schema->string()->description('The id of the notification.')->required(),
            'title' => $schema->string()->description('What happened, in one line.'),
            'text' => $schema->string()->description('More about it, in plain words.'),
            'recipient' => $schema->string()->description('The id of the actor it is for.'),
            'status' => $schema->string()->enum(NotificationStatus::class)->description('The new status.'),
        ];
    }
}

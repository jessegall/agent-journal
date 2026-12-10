<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Notifications\Commands\UpdateNotification\UpdateNotificationCommand;
use Domain\Notifications\Data\UpdateNotificationData;
use Domain\Notifications\Enums\NotificationStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a notification; what is left out stays.')]
final class UpdateNotificationTool extends CommandTool
{
    protected string $name = 'notifications_update';

    /**
     * The arguments the tool takes.
     */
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

    /**
     * Builds the command that updates the notification.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'text', 'recipient', 'status']);
        $data = UpdateNotificationData::validateAndCreate($changes);

        return new UpdateNotificationCommand($actor->getKey(), $request->string('notification')->toString(), $data);
    }
}

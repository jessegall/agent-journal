<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Notifications\Commands\DeleteNotification\DeleteNotificationCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a notification.')]
final class DeleteNotificationTool extends CommandTool
{
    protected string $name = 'notifications_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'notification' => $schema->string()->description('The id of the notification.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the notification.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteNotificationCommand($actor->getKey(), $request->string('notification')->toString());
    }
}

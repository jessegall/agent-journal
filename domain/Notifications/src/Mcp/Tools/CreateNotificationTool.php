<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Domain\Notifications\Data\CreateNotificationData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a notification with the next notification number.')]
final class CreateNotificationTool extends CommandTool
{
    protected string $name = 'notifications_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What happened, in one line.')->required(),
            'text' => $schema->string()->description('More about it, in plain words.')->required(),
            'recipient' => $schema->string()->description('The id of the actor it is for.')->required(),
        ];
    }

    /**
     * Builds the command that creates the notification.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $text = $request->string('text')->toString();
        $recipient = $request->string('recipient')->toString();

        $data = CreateNotificationData::validateAndCreate([
            'title' => $title,
            'text' => $text,
            'recipient' => $recipient,
        ]);

        return new CreateNotificationCommand($actor->getKey(), $data);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Notifications\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Notifications\Commands\CreateNotification\CreateNotificationCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a notification with the next notification number.')]
final class CreateNotificationTool extends CommandTool
{
    protected string $name = 'notifications_create';

    protected string $command = CreateNotificationCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('What happened, in one line.')->required(),
            'text' => $schema->string()->description('More about it, in plain words.')->required(),
            'recipient' => $schema->string()->description('The id of the actor it is for.')->required(),
        ];
    }
}

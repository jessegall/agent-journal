<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Core\Inboxes\Data\CreateMessageData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use PhpOption\None;

#[Description('Writes a message in an inbox.')]
final class CreateMessageTool extends CommandTool
{
    protected string $name = 'messages_create';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'body' => $schema->string()->description('The text of the message.')->required(),
        ];
    }

    /**
     * The command to run: creates the message in the inbox.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateMessageData::validateAndCreate(['body' => $request->string('body')->toString()]);

        $inboxId = $request->string('inbox')->toString();

        return new CreateMessageCommand($actor->getKey(), $inboxId, $data, None::create());
    }
}

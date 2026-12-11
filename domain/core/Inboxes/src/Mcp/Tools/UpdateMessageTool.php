<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Data\UpdateMessageData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes the text of a message you wrote.')]
final class UpdateMessageTool extends CommandTool
{
    protected string $name = 'messages_update';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'message' => $schema->string()->description('The id of the message.')->required(),
            'body' => $schema->string()->description('The text of the message.')->required(),
        ];
    }

    /**
     * The command to run: updates the message.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = UpdateMessageData::validateAndCreate(['body' => $request->string('body')->toString()]);

        return new UpdateMessageCommand($actor->getKey(), $request->string('inbox')->toString(), $request->string('message')->toString(), $data);
    }
}

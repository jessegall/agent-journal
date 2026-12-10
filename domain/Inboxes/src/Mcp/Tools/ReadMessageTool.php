<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Opens a message, which records you as its reader.')]
final class ReadMessageTool extends CommandTool
{
    protected string $name = 'messages_read';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'message' => $schema->string()->description('The id of the message.')->required(),
        ];
    }

    /**
     * The command the request asks for: records the actor as a reader of the message.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new ReadMessageCommand($actor->getKey(), $request->string('inbox')->toString(), $request->string('message')->toString());
    }
}

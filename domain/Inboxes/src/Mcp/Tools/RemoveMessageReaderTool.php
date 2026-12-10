<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Marks a message unread again for you.')]
final class RemoveMessageReaderTool extends CommandTool
{
    protected string $name = 'messages_remove_reader';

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
     * The command the request asks for: removes the actor from the message's readers.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new RemoveMessageReaderCommand($actor->getKey(), $request->string('inbox')->toString(), $request->string('message')->toString());
    }
}

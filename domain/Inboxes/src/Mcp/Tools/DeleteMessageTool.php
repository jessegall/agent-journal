<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a message.')]
final class DeleteMessageTool extends CommandTool
{
    protected string $name = 'messages_delete';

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
     * The command the request asks for: deletes the message.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteMessageCommand($actor->getKey(), $request->string('inbox')->toString(), $request->string('message')->toString());
    }
}

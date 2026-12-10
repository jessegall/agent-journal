<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Mcp\CommandTool;
use Domain\Inboxes\Commands\CreateMessage\CreateMessageCommand;
use Domain\Inboxes\Data\CreateMessageData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Writes a message in an inbox.')]
final class CreateMessageTool extends CommandTool
{
    protected string $name = 'messages_create';

    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'body' => $schema->string()->description('The text of the message.')->required(),
        ];
    }

    protected function commandFor(Request $request, Actor $actor): Command
    {
        $data = CreateMessageData::validateAndCreate(['body' => $request->string('body')->toString()]);

        return new CreateMessageCommand($actor->getKey(), $request->string('inbox')->toString(), $data);
    }
}

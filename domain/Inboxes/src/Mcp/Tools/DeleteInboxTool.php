<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes an inbox with its members and messages.')]
final class DeleteInboxTool extends CommandTool
{
    protected string $name = 'inboxes_delete';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
        ];
    }

    /**
     * The command the request asks for: deletes the inbox.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteInboxCommand($actor->getKey(), $request->string('inbox')->toString());
    }
}

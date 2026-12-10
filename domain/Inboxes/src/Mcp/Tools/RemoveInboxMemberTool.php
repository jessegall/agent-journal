<?php

declare(strict_types=1);

namespace Domain\Inboxes\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Removes an actor from an inbox.')]
final class RemoveInboxMemberTool extends CommandTool
{
    protected string $name = 'inboxes_remove_member';

    /**
     * The input the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'member' => $schema->string()->description('The id of the actor.')->required(),
        ];
    }

    /**
     * The command the request asks for: removes the actor from the inbox.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new RemoveInboxMemberCommand($actor->getKey(), $request->string('inbox')->toString(), $request->string('member')->toString());
    }
}

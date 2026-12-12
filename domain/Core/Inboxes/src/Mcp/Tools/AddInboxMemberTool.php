<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\AddInboxMember\AddInboxMemberCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Adds an actor to an inbox.')]
final class AddInboxMemberTool extends CommandTool
{
    protected string $name = 'inboxes_add_member';

    protected string $command = AddInboxMemberCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description('The id of the inbox.')->required(),
            'member' => $schema->string()->description('The id of the actor.')->required(),
        ];
    }
}

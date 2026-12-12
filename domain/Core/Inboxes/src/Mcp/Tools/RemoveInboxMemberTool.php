<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Removes an actor from an inbox.')]
final class RemoveInboxMemberTool extends CommandTool
{
    protected string $name = 'inboxes_remove_member';

    protected string $command = RemoveInboxMemberCommand::class;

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

<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RemoveInboxMember\RemoveInboxMemberCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('inboxes_remove_member')]
#[Policy(Inbox::class, Authorize::Update)]
#[Description('inboxes.mcp.tools.remove_inbox_member.description')]
final class RemoveInboxMemberTool extends CommandTool
{
    protected string $command = RemoveInboxMemberCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.remove_inbox_member.inbox.description'))
                ->required(),
            'member' => $schema->string()
                ->description(__('inboxes.mcp.tools.remove_inbox_member.member.description'))
                ->required(),
        ];
    }
}

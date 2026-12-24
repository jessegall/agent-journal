<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\DeleteInbox\DeleteInboxCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('inboxes_delete')]
#[Description('inboxes.mcp.tools.delete_inbox.description')]
#[Policy(Inbox::class, Authorize::Delete)]
final class DeleteInboxTool extends CommandTool
{
    protected string $command = DeleteInboxCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.delete_inbox.inbox.description'))
                ->required(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\DeleteMessage\DeleteMessageCommand;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WritesMessage]
#[Name('messages_delete')]
#[Description('inboxes.mcp.tools.delete_message.description.deletes_a_message')]
#[Policy(Message::class, Authorize::Delete)]
final class DeleteMessageTool extends CommandTool
{
    protected string $command = DeleteMessageCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.delete_message.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.delete_message.description.the_id_of'))
                ->required(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Attributes\WritesMessage;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Models\Message;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[WritesMessage]
#[Name('messages_update')]
#[Description('inboxes.mcp.tools.update_message.description.changes_the_text')]
#[Policy(Message::class, Authorize::Update)]
final class UpdateMessageTool extends CommandTool
{
    protected string $command = UpdateMessageCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_message.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_message.description.the_id_of'))
                ->required(),
            'body' => $schema->string()
                ->description(__('inboxes.mcp.tools.update_message.body.description'))
                ->required(),
        ];
    }
}

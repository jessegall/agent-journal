<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('messages_remove_reader')]
#[UseWords('inboxes.mcp.tools.remove_message_reader.done')]
#[Description('inboxes.mcp.tools.remove_message_reader.description.marks_a_message')]
#[Policy(Inbox::class, Authorize::Read)]
final class RemoveMessageReaderTool extends CommandTool
{
    protected string $command = RemoveMessageReaderCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.remove_message_reader.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.remove_message_reader.description.the_id_of'))
                ->required(),
        ];
    }
}

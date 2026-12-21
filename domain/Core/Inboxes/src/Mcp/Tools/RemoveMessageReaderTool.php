<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\Attributes\UseWords;
use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('messages_remove_reader')]
#[Description('inboxes.mcp.tools.remove_message_reader.description.marks_a_message')]
#[UseWords('inboxes.mcp.tools.remove_message_reader.done')]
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

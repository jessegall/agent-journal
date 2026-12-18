<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Core\Inboxes\Commands\RemoveMessageReader\RemoveMessageReaderCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('inboxes.mcp.tools.remove_message_reader.description.marks_a_message')]
final class RemoveMessageReaderTool extends CommandTool
{
    protected string $name = 'messages_remove_reader';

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

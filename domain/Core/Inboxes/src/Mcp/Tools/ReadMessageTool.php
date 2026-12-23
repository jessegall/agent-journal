<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Mcp\Tools;

use App\Mcp\Attributes\KeptByEveryProfile;
use App\Mcp\CommandTool;
use App\Mcp\ToolReceipt;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[KeptByEveryProfile]
#[Name('messages_read')]
#[Description('inboxes.mcp.tools.read_message.description.opens_a_message')]
final class ReadMessageTool extends CommandTool
{
    protected string $command = ReadMessageCommand::class;

    /**
     * The input the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.inbox.description'))
                ->required(),
            'message' => $schema->string()
                ->description(__('inboxes.mcp.tools.read_message.description.the_id_of'))
                ->required(),
        ];
    }

    /**
     * The whole message, without its empty fields.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        assert($result instanceof MessageResource);

        return ToolReceipt::filledFieldsOf($result);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Chat\Commands\CreateChatMark\CreateChatMarkCommand;
use Domain\Chat\Enums\ChatMarkType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('chat.mcp.tools.create_mark.description')]
final class CreateChatMarkTool extends CommandTool
{
    protected string $name = 'chat_marks_create';

    protected string $command = CreateChatMarkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'inbox' => $schema->string()->description(__('chat.mcp.tools.create_mark.inbox.description'))->required(),
            'type' => $schema->string()->enum(ChatMarkType::class)->description(__('chat.mcp.tools.create_mark.type.description'))->required(),
            'subject' => $schema->string()->description(__('chat.mcp.tools.create_mark.subject.description')),
        ];
    }
}

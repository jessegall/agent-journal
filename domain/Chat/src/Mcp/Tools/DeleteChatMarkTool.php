<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('chat.mcp.tools.delete_mark.description')]
final class DeleteChatMarkTool extends CommandTool
{
    protected string $name = 'chat_marks_delete';

    protected string $command = DeleteChatMarkCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'mark' => $schema->string()->description(__('chat.mcp.tools.delete_mark.mark.description'))->required(),
        ];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Chat\Commands\DeleteChatMark\DeleteChatMarkCommand;
use Domain\Chat\Models\ChatMark;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('chat_marks_delete')]
#[Policy(ChatMark::class, Authorize::Delete)]
#[Description('chat.mcp.tools.delete_mark.description')]
final class DeleteChatMarkTool extends CommandTool
{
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

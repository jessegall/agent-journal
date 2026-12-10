<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Chat\Commands\PinMessage\PinMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

/**
 * @deprecated
 */
#[IsIdempotent]
#[Name('messages_pin')]
#[IsDestructive(false)]
#[DispatchesCommand(PinMessageCommand::class)]
#[Description('Pin a readable message for yourself in one inbox.')]
final class PinMessageTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->recordIdArgument($schema),
            'message_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): PinMessageCommand
    {
        $inboxId = $arguments->ulid('inbox_id');
        $messageId = $arguments->ulid('message_id');

        return new PinMessageCommand($inboxId, $messageId);
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['pinned' => true]);
    }
}

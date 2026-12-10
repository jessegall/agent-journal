<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\JournalWriteTool;
use Domain\Chat\Commands\UnpinMessage\UnpinMessageCommand;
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
#[IsDestructive(false)]
#[Name('messages_unpin')]
#[DispatchesCommand(UnpinMessageCommand::class)]
#[Description('Remove your pin from a message in an inbox.')]
final class UnpinMessageTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->recordIdArgument($schema),
            'message_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): UnpinMessageCommand
    {
        $inboxId = $arguments->ulid('inbox_id');
        $messageId = $arguments->ulid('message_id');

        return new UnpinMessageCommand($inboxId, $messageId);
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['unpinned' => true]);
    }
}

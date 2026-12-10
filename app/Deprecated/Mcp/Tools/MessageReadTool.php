<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\MessageSearchAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use App\Deprecated\Mcp\Tools\MessageWriteTool;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('messages_read')]
#[DispatchesCommand(ReadMessageCommand::class)]
#[Description('Read one message of an inbox you are attached to; reading it is what lets you answer it.')]
final class MessageReadTool extends MessageWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            MessageSearchAccess::INBOX_ARGUMENT => $this->recordIdArgument($schema),
            MessageSearchAccess::ID_ARGUMENT => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $inboxId = $arguments->text(MessageSearchAccess::INBOX_ARGUMENT);
        $messageId = $arguments->text(MessageSearchAccess::ID_ARGUMENT);

        return new ReadMessageCommand(
            $inboxId,
            $messageId,
        );
    }

    protected function payload(mixed $message): array
    {
        return ['message' => $message];
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Messages\Commands\ReadUnreadMessages\ReadUnreadMessagesCommand;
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
#[Name('messages_read_unread')]
#[DispatchesCommand(ReadUnreadMessagesCommand::class)]
#[Description('Read every message of your inboxes you have not read yet, oldest first.')]
final class MessageReadUnreadTool extends MessageWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        return new ReadUnreadMessagesCommand();
    }

    protected function payload(mixed $messages): array
    {
        return ['messages' => $messages];
    }
}

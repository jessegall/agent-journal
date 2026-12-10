<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\Command;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Support\Data\RecordIdentity;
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
#[Name('messages_send')]
#[DispatchesCommand(SendMessageCommand::class)]
#[Description('Send a message into an inbox you are attached to; name target_message_number to reply to that message of the inbox.')]
final class MessageSendTool extends MessageWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->recordIdArgument($schema),
            'body' => $schema->string()->required(),
            'target_message_number' => $schema->integer()->min(1),
        ];
    }

    protected function command(ToolArgumentSet $arguments): Command
    {
        $inboxId = $arguments->text('inbox_id');
        $body = $arguments->text('body');
        $targetMessageNumber = $arguments->optionalPositiveInteger('target_message_number');

        return new SendMessageCommand(
            $inboxId,
            $body,
            $targetMessageNumber,
        );
    }

    protected function payload(mixed $message): array
    {
        return ['message_id' => RecordIdentity::from($message)->id];
    }
}

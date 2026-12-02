<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Attributes\VisibleToProfiles;
use App\Mcp\Enums\DiscoveryProfile;
use App\Mcp\Support\ToolArguments;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('messages_send')]
#[Dispatches(SendMessageCommand::class)]
#[VisibleToProfiles(
    DiscoveryProfile::Agent,
    DiscoveryProfile::WritingSubagent,
    DiscoveryProfile::ReadOnlySubagent,
)]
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

    protected function command(ToolArguments $arguments): Command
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

    protected function payload(mixed $messageId): array
    {
        return ['message_id' => $messageId];
    }
}

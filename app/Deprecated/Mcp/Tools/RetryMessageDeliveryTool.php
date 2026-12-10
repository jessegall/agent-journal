<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Messages\Commands\RetryDelivery\RetryDeliveryCommand;
use App\Messages\MessageSearchAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;
use App\Deprecated\Mcp\Tools\JournalWriteTool;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('messages_retry_delivery')]
#[DispatchesCommand(RetryDeliveryCommand::class)]
#[Description('Queue one of your messages again after delivery failed.')]
final class RetryMessageDeliveryTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            MessageSearchAccess::INBOX_ARGUMENT => $this->recordIdArgument($schema),
            MessageSearchAccess::ID_ARGUMENT => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RetryDeliveryCommand
    {
        $inboxId = $arguments->ulid(MessageSearchAccess::INBOX_ARGUMENT);
        $messageId = $arguments->ulid(MessageSearchAccess::ID_ARGUMENT);

        return new RetryDeliveryCommand(
            inboxId: $inboxId,
            messageId: $messageId,
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['queued' => true]);
    }
}

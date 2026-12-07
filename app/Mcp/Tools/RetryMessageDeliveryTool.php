<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Bus\Attributes\DispatchesCommand;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Messages\Commands\RetryDelivery\RetryDeliveryCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\Option;

#[Name('messages_retry_delivery')]
#[IsIdempotent]
#[IsDestructive(false)]
#[DispatchesCommand(RetryDeliveryCommand::class)]
#[Description('Queue one of your messages again after delivery failed.')]
final class RetryMessageDeliveryTool extends JournalWriteTool
{
    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'message_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function command(ToolArgumentSet $arguments): RetryDeliveryCommand
    {
        return new RetryDeliveryCommand(
            messageId: $arguments->ulid('message_id'),
        );
    }

    /** @param  Option<mixed>  $replied */
    protected function present(Option $replied): ToolResult
    {
        return ToolResult::succeeded(['queued' => true]);
    }
}

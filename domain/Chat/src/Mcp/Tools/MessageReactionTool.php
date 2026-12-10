<?php

declare(strict_types=1);

namespace Domain\Chat\Mcp\Tools;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Mcp\Tools\MessageWriteTool;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Messages\MessageSearchAccess;
use Domain\Chat\Commands\ReactToMessage\ReactToMessageCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[Name(self::NAME)]
#[IsIdempotent(false)]
#[IsDestructive(false)]
#[DispatchesCommand(ReactToMessageCommand::class)]
#[Description('React to a message with one emoji: a reply to it whose whole body is that emoji.')]
final class MessageReactionTool extends MessageWriteTool
{
    public const string NAME = 'message_reactions';

    /**
     * The most characters an emoji with its modifiers takes.
     */
    private const int EMOJI_CHARACTER_LIMIT = 32;

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            MessageSearchAccess::INBOX_ARGUMENT => $this->recordIdArgument($schema),
            MessageSearchAccess::ID_ARGUMENT => $this->recordIdArgument($schema),
            'emoji' => $schema->string()->max(self::EMOJI_CHARACTER_LIMIT)->required(),
        ];
    }

    protected function command(ToolArgumentSet $arguments): ReactToMessageCommand
    {
        $inboxId = $arguments->ulid(MessageSearchAccess::INBOX_ARGUMENT);
        $messageId = $arguments->ulid(MessageSearchAccess::ID_ARGUMENT);
        $emoji = $arguments->text('emoji');

        return new ReactToMessageCommand(
            $inboxId,
            $messageId,
            $emoji,
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function payload(mixed $reply): array
    {
        return ['message_id' => RecordIdentity::from($reply)->id];
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\ChatCommand;
use Domain\Chat\Enums\ChatMessageType;

/**
 * Shows a source in an inbox's chat as the type given, once; only the chat domain's own listeners run it.
 *
 * @extends ChatCommand<string>
 */
final readonly class CreateChatMessageCommand extends ChatCommand
{
    public RecordIdentity $source;

    public function __construct(
        public string $chatId,
        Identifiable $source,
        public ChatMessageType $type,
    ) {
        $this->source = RecordIdentity::of($source);
    }
}

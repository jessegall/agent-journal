<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Bus\Command;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\Enums\ChatMessageType;

/**
 * Shows a source in an inbox's chat as the type given, once; only the chat domain's own listeners run it.
 *
 * @extends Command<string>
 */
final readonly class CreateChatMessageCommand extends Command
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

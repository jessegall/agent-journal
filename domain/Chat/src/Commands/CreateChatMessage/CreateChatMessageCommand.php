<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMessage;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Records\Contracts\AuthoredModel;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;
use Domain\Chat\ChatCommand;
use Domain\Chat\Enums\ChatMessageType;

/**
 * Shows a record in an inbox's chat as the type given, once; only the chat domain's own listeners and handlers run
 * it. It carries the record's author, so its handler reads no record.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[HandledBy(CreateChatMessageHandler::class)]
final readonly class CreateChatMessageCommand extends ChatCommand
{
    public function __construct(
        public string $inboxId,
        public RecordIdentity $source,
        public ActorReference $author,
        public ChatMessageType $type,
    ) {}

    /**
     * The command for a record its sender holds.
     */
    public static function of(string $inboxId, AuthoredModel&Identifiable $record, ChatMessageType $type): self
    {
        return new self($inboxId, RecordIdentity::of($record), $record->author(), $type);
    }
}

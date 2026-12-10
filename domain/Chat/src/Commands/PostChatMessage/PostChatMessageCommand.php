<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Messages\Dtos\IncomingFile;
use Domain\Chat\ChatCommand;

/**
 * Posts the composer's message into a chat with the files attached to it, as a reply when it names the message it
 * answers; the answer is the new message's id. Sending the message reads the sender's membership, reply target and
 * recipients without locking them.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class PostChatMessageCommand extends ChatCommand
{
    /**
     * @param  list<IncomingFile>  $files
     */
    public function __construct(
        public string $inboxId,
        public string $body,
        public int|null $targetMessageNumber = null,
        public array $files = [],
        public int|null $editorSaveVersion = null,
    ) {}
}

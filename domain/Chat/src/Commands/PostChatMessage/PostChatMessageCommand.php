<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\PostChatMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\Dtos\IncomingFile;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Posts the composer's message into a chat with the files attached to it, as a reply when it names the message it
 * answers; the answer is the new message's id. Sending the message reads the sender's membership, reply target and
 * recipients without locking them.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[Authorize(InboxPolicy::class, AccessType::SendMessages)]
final readonly class PostChatMessageCommand extends ChatCommand
{
    /**
     * @param  list<IncomingFile>  $files
     */
    public function __construct(
        public string $inboxId,
        #[Required]
        public string $body,
        public int|null $targetMessageNumber = null,
        public array $files = [],
        public int|null $editorSaveVersion = null,
    ) {}
}

<?php

declare(strict_types=1);

namespace App\Messages\Commands\SendMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use App\Messages\Enums\MessagePurpose;
use App\Messages\MessageCommand;
use App\Support\Data\RecordIdentity;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * Sends a message into an inbox the actor is attached to, or as the journal into any inbox, as a reply to the target
 * message when one is given; a message wakes its readers, a reaction wakes no one. The answer is the new message's id.
 * Sender membership, the target message and the recipients are read without locking those rows.
 *
 * @extends MessageCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(SendMessageHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::SendMessages)]
final readonly class SendMessageCommand extends MessageCommand
{
    public function __construct(
        public string $inboxId,
        #[Required]
        public string $body,
        public int|null $targetMessageNumber = null,
        public MessagePurpose $purpose = MessagePurpose::Message,
    ) {}
}

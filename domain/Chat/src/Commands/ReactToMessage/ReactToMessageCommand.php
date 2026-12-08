<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\ReadsOneSnapshot;
use App\Bus\Attributes\RetainedActorRequestKey;
use App\Inboxes\Policies\InboxPolicy;
use App\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;

/**
 * Reacts to a message with one emoji: an ordinary reply to it whose whole body is that emoji. The reacted-to message
 * and the sender's membership of its inbox are read without locks.
 *
 * @extends ChatCommand<RecordIdentity>
 */
#[ReadsOneSnapshot]
#[RetainedActorRequestKey]
#[HandledBy(ReactToMessageHandler::class)]
#[Authorize(InboxPolicy::class, AccessType::SendMessages)]
final readonly class ReactToMessageCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $messageId, public string $emoji) {}
}

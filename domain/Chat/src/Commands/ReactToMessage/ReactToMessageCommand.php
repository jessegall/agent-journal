<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReactToMessage;

use App\Deprecated\Bus\Attributes\NeedsOneSnapshot;
use App\Deprecated\Bus\Attributes\RetainedActorRequestKey;
use App\Deprecated\Support\Data\RecordIdentity;
use Domain\Chat\ChatCommand;

/**
 * Reacts to a message with one emoji: an ordinary reply to it whose whole body is that emoji. The reacted-to message
 * and the sender's membership of its inbox are read without locks.
 *
 * @extends ChatCommand<RecordIdentity>
 *
 * @deprecated
 */
#[NeedsOneSnapshot]
#[RetainedActorRequestKey]
final readonly class ReactToMessageCommand extends ChatCommand
{
    public function __construct(public string $inboxId, public string $messageId, public string $emoji) {}
}

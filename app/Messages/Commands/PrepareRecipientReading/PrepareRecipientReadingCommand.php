<?php

declare(strict_types=1);

namespace App\Messages\Commands\PrepareRecipientReading;

use App\Actors\ActorReference;
use App\Bus\Attributes\RepeatableRead;
use App\Bus\Command;

/**
 * Readies an agent attached to an inbox to read a message sent there: the inbox's reading state goes on its stack and
 * the agent is asked for its attention; only a send runs it.
 *
 * @extends Command<null>
 */
#[RepeatableRead]
final readonly class PrepareRecipientReadingCommand extends Command
{
    public function __construct(
        public ActorReference $agent,
        public string $inboxId,
        public string $messageId,
    ) {}
}

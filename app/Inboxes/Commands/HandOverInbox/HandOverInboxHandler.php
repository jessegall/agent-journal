<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\HandOverInbox;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Generator;

/**
 * Runs the join and the leave; it raises no event of its own.
 */
#[AtomicChildren('The join and the leave commit together, so only the final member set is addressed.')]
final readonly class HandOverInboxHandler implements CommandHandler
{
    /**
     * @return Generator<int, JoinInboxCommand|LeaveInboxCommand, null, void>
     */
    public function handle(HandOverInboxCommand $command): Generator
    {
        yield new JoinInboxCommand($command->inboxId, $command->to);

        yield new LeaveInboxCommand($command->inboxId, [$command->from]);
    }
}

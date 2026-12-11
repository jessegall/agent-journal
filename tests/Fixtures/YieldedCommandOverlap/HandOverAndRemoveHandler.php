<?php

declare(strict_types=1);

namespace Tests\Fixtures\YieldedCommandOverlap;

use App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Generator;

/**
 * Hands an inbox over and also removes the member it was handed over from, which the hand-over already does.
 */
#[Atomic]
final readonly class HandOverAndRemoveHandler implements CommandHandler
{
    /**
     * @return Generator<int, HandOverInboxCommand|RemoveInboxMembersCommand, mixed, void>
     */
    public function handle(HandOverAndRemoveCommand $command): Generator
    {
        yield new HandOverInboxCommand($command->inboxId, $command->from, $command->to);
        yield new RemoveInboxMembersCommand($command->inboxId, [$command->from]);
    }
}

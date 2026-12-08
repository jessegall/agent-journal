<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\HandOverInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use Generator;

/**
 * Runs the join and the leave; it raises no event of its own.
 */
#[Atomic]
#[Lock(InboxResolver::class)]
final readonly class HandOverInboxHandler implements CommandHandler
{
    /**
     * @return Generator<int, JoinInboxCommand|RemoveInboxMembersCommand, null, void>
     */
    public function handle(HandOverInboxCommand $command): Generator
    {
        $inboxId = $command->inboxId;

        yield new JoinInboxCommand($inboxId, $command->to);
        yield new RemoveInboxMembersCommand($inboxId, [$command->from]);
    }
}

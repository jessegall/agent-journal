<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use App\Inboxes\Models\Inbox;
use Generator;

/**
 * Removes the caller from the inbox its policy found it in; it raises no event of its own.
 */
#[Atomic]
final readonly class LeaveInboxHandler implements CommandHandler
{
    /**
     * @return Generator<int, RemoveInboxMembersCommand, mixed, void>
     */
    public function handle(LeaveInboxCommand $command, Inbox $inbox): Generator
    {
        $caller = $command->actor();

        yield new RemoveInboxMembersCommand($inbox->id, [$caller]);
    }
}

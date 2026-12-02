<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\InboxAddresses;
use App\Inboxes\Models\InboxMember;
use App\Support\Time\Contracts\ServerClock;

/**
 * Attaches the actor to the inbox and moves the inbox's address to its new member set.
 */
final readonly class JoinInboxHandler implements CommandHandler
{
    public function __construct(private ServerClock $clock, private InboxAddresses $addresses) {}

    public function handle(JoinInboxCommand $command): void
    {
        $this->addresses->changeMembers(
            $command->inboxId,
            fn () => InboxMember::create($command->inboxId, $command->actor, $this->clock->now()),
        );
    }
}

<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\InboxAccess;
use App\Inboxes\InboxMembershipService;
use App\Inboxes\Models\Inbox;

/**
 * Checks the opener and the members, then opens or finds the members' inbox through its address.
 */
final readonly class OpenInboxHandler implements CommandHandler
{
    public function __construct(private InboxAccess $access, private InboxMembershipService $addresses) {}

    public function handle(OpenInboxCommand $command): Inbox
    {
        $members = InboxMemberGroup::of($command->members);
        $this->access->assertCanOpen($command->actor(), $members);

        return $this->addresses->open($members, $command->title);
    }
}

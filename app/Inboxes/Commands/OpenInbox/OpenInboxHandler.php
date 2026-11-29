<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\InboxAccess;
use App\Inboxes\InboxAddresses;
use App\Inboxes\Values\InboxMembers;

/**
 * Checks the opener and the members, then opens or finds the members' inbox through its address.
 */
final readonly class OpenInboxHandler implements CommandHandler
{
    public function __construct(private InboxAccess $access, private InboxAddresses $addresses) {}

    public function handle(OpenInboxCommand $command): string
    {
        $members = new InboxMembers($command->members);
        $this->access->assertCanOpen($command->dispatchedBy(), $members);

        return $this->addresses->open($members, $command->title)->id;
    }
}

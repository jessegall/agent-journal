<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\AddInboxMember;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Support\OutsiderPlaces;

#[Handles(AddInboxMemberCommand::class)]
final readonly class AddInboxMemberHandler extends CommandHandler
{
    public function __construct(private OutsiderPlaces $places) {}

    /**
     * Adds the actor to the members of the inbox; refused for someone of another journal whose chat is another one.
     */
    public function handle(Inbox $inbox, Actor $member, InboxAccess $access): Inbox
    {
        $this->places->assertMayEnter($inbox, $member);

        $inbox->addMember($member, $access);

        return $inbox;
    }
}

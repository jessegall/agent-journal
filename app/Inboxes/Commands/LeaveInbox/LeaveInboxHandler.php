<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\LeaveInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\InboxMembershipService;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

/**
 * Detaches each of the actors from the inbox and moves the inbox's address to the members left; an actor that is no
 * member is passed over.
 */
final readonly class LeaveInboxHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

        // ----------[ Dependencies ]----------

        private ServerClock $clock,
        private InboxMembershipService $addresses,

    ) {}

    public function handle(LeaveInboxCommand $command): void
    {
        $this->addresses->changeMembers($command->inboxId, function () use ($command): void {
            foreach ($command->actors as $actor) {
                $found = $this->member->activeFor($command->inboxId, $actor)->optional()->resolve();

                if ($found->isDefined()) {
                    $member = $found->get();
                    $member->leave($this->clock->now());
                }
            }
        });
    }
}

<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\JoinInbox;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\InboxMembershipService;
use App\Inboxes\Models\InboxMember;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;

/**
 * Attaches the actor to the inbox and moves the inbox's address to its new member set.
 */
final readonly class JoinInboxHandler implements CommandHandler
{
    public function __construct(
        private ServerClock $clock,
        private InboxMembershipService $addresses,
        #[Resolver]
        private InboxMemberResolver $inboxMemberResolver,
    ) {}

    public function handle(JoinInboxCommand $command): void
    {
        $this->addresses->changeMembers(
            $command->inboxId,
            fn () => $this->attach($command),
        );
    }

    /**
     * Attaches the actor to the inbox; an actor already attached stays as it is.
     */
    private function attach(JoinInboxCommand $command): void
    {
        if ($this->inboxMemberResolver->isAttached($command->inboxId, $command->actor)->resolve()) {
            return;
        }

        InboxMember::create($command->inboxId, $command->actor, $this->clock->now());
    }
}

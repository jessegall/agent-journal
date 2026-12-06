<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\MoveInboxAddress;

use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMemberSet;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Takes the inbox's address off its earlier member set and puts it on the set of its members now, unless another
 * inbox already holds that set; an inbox left empty holds no address.
 */
final readonly class MoveInboxAddressHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private InboxResolver $inbox,

        #[Resolver]
        private InboxMemberSetResolver $set,

        #[Resolver]
        private InboxMemberResolver $member,

    ) {}

    public function handle(MoveInboxAddressCommand $command): void
    {
        $inbox = $this->inbox->resolve();
        $address = $this->set->forInbox($inbox->id)->optional()->resolve();
        $address->forAll(static fn (InboxMemberSet $set) => $set->detach());
        $actors = $this->member->activeActorsFor($inbox->id)->resolve();

        if ($actors === []) {
            return;
        }

        $key = InboxMemberGroup::of($actors)->key();

        if (! $this->set->isHeld($key)->resolve()) {
            InboxMemberSet::create($key, $inbox);
        }
    }
}

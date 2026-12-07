<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorRepository;
use App\Actors\Enums\ActorAbility;
use App\Actors\Exceptions\ActorUnavailable;
use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\OpenMemberInbox\OpenMemberInboxCommand;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxResolver;
use Generator;

/**
 * Checks the opener and the members, then opens or finds the members' inbox through its address.
 */
#[Atomic]
final readonly class OpenInboxHandler implements CommandHandler
{
    public function __construct(
        private ActorRepository $actors,
        private InboxEligibility $eligibility,
    ) {}

    /**
     * @return Generator<int, OpenMemberInboxCommand, mixed, Inbox>
     */
    public function handle(OpenInboxCommand $command): Generator
    {
        $members = InboxMemberGroup::of($command->members);
        $this->assertCanOpen($command->actor(), $members);

        $opened = yield from Child::result(new OpenMemberInboxCommand($members->actors, $command->title));

        return InboxResolver::one($opened->id)->resolve();
    }

    /**
     * Refuses an opener outside the members, and a member who is unknown or not admitted; the system opens any.
     *
     * @throws InvalidInboxMemberGroup
     */
    private function assertCanOpen(ActorReference $opener, InboxMemberGroup $members): void
    {
        $system = ActorReference::system();

        if ($opener->isSameAs($system)) {
            return;
        }

        foreach ($members->actors as $member) {
            if ($member->isSameAs($system)) {
                throw InvalidInboxMemberGroup::unknownMember($member->text());
            }

            $this->assertKnown($member);
            $this->assertAdmitted($member);
        }

        $openers = array_filter($members->actors, fn (ActorReference $member) => $member->isSameAs($opener));

        if ($openers === []) {
            throw InvalidInboxMemberGroup::openerNotAMember();
        }
    }

    /**
     * @throws InvalidInboxMemberGroup
     */
    private function assertKnown(ActorReference $member): void
    {
        try {
            $this->actors->get($member);
        } catch (ActorUnavailable $missing) {
            throw InvalidInboxMemberGroup::unknownMember($member->text(), $missing);
        }
    }

    /**
     * @throws InvalidInboxMemberGroup
     */
    private function assertAdmitted(ActorReference $member): void
    {
        if (ActorAbility::UsesInboxInBrowser->isHeldBy($member) && ! $this->eligibility->isAdmitted($member)) {
            throw InvalidInboxMemberGroup::unknownMember($member->text());
        }
    }
}

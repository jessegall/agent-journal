<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\Contracts\ActorRepository;
use App\Actors\Exceptions\ActorUnavailable;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Data\InboxMembers;
use App\Inboxes\Exceptions\InvalidInboxMembers;
use App\Support\ActorReference;

/**
 * Who may open an inbox for a member set: an interactive opener only for a set it is part of, never naming the
 * journal itself; every member a known actor, and a user one admitted to inboxes. The journal's own trusted entries
 * open for the members they name, as provisioning does before an actor is admitted.
 */
final readonly class InboxAccess
{
    public function __construct(private ActorRepository $actors, private InboxEligibility $eligibility) {}

    /**
     * @throws InvalidInboxMembers
     */
    public function assertCanOpen(ActorReference $opener, InboxMembers $members): void
    {
        $system = ActorReference::system();

        if ($opener->isSameAs($system)) {
            return;
        }

        foreach ($members->actors as $member) {
            if ($member->isSameAs($system)) {
                throw InvalidInboxMembers::unknownMember($member->text());
            }

            $this->assertKnown($member);
            $this->assertAdmitted($member);
        }

        $openers = array_filter($members->actors, fn (ActorReference $member) => $member->isSameAs($opener));

        if ($openers === []) {
            throw InvalidInboxMembers::openerNotAMember();
        }
    }

    /**
     * @throws InvalidInboxMembers
     */
    private function assertKnown(ActorReference $member): void
    {
        try {
            $this->actors->get($member);
        } catch (ActorUnavailable $missing) {
            throw InvalidInboxMembers::unknownMember($member->text(), $missing);
        }
    }

    /**
     * @throws InvalidInboxMembers
     */
    private function assertAdmitted(ActorReference $member): void
    {
        if ($member->isUser() && ! $this->eligibility->isAdmitted($member)) {
            throw InvalidInboxMembers::unknownMember($member->text());
        }
    }
}

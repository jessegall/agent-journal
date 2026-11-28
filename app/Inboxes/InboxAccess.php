<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\Contracts\ActorResolver;
use App\Exceptions\ActorUnavailable;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Exceptions\InvalidInboxMembers;
use App\Inboxes\Values\InboxMembers;
use App\Support\ActorReference;

/**
 * Who may open an inbox for a member set: an interactive opener only for a set it is part of, never naming the
 * journal itself; every member a known actor, and a user one admitted to inboxes. The journal's own trusted entries
 * open for any known members.
 */
final readonly class InboxAccess
{
    public function __construct(private ActorResolver $actors, private InboxEligibility $eligibility) {}

    /**
     * @throws InvalidInboxMembers
     */
    public function assertMayOpen(ActorReference $opener, InboxMembers $members): void
    {
        $system = ActorReference::system();
        $trusted = $opener->isSameAs($system);
        $openerIsMember = false;

        foreach ($members->actors as $member) {
            $openerIsMember = $openerIsMember || $member->isSameAs($opener);

            if (! $trusted && $member->isSameAs($system)) {
                throw InvalidInboxMembers::unknownMember($member->text());
            }

            $this->assertEligible($member);
        }

        if (! $trusted && ! $openerIsMember) {
            throw InvalidInboxMembers::openerNotAMember();
        }
    }

    /**
     * @throws InvalidInboxMembers
     */
    private function assertEligible(ActorReference $member): void
    {
        try {
            $this->actors->get($member);
        } catch (ActorUnavailable $missing) {
            throw InvalidInboxMembers::unknownMember($member->text());
        }

        if ($member->isUser() && ! $this->eligibility->isAdmitted($member)) {
            throw InvalidInboxMembers::unknownMember($member->text());
        }
    }
}

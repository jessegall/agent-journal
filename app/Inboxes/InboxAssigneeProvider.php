<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssigneeProvider;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\AssigneeInboxResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Resolvers\Inboxes\LockedNamedInboxResolver;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;
use App\Support\Resolver\Attributes\Lock;

/**
 * Core's inboxes as holders of work: any of them may receive work, and every signed-in actor sees them by their label.
 */
final readonly class InboxAssigneeProvider implements AssigneeProvider
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private CurrentActor $actors,

    ) {}

    /**
     * @throws AssigneeUnavailable
     */
    public function requireEligible(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        return AssigneeInboxResolver::of($recipient)->resolve();
    }

    /**
     * @throws AssigneeUnavailable
     */
    public function requireExclusive(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        return AssigneeInboxResolver::of($recipient)->resolve();
    }

    /**
     * @param  list<AssigneeIdentity>  $assignees
     * @return list<AssigneeName>
     */
    public function names(array $assignees): array
    {
        $this->actors->actor();
        $inboxIds = array_map(fn (AssigneeIdentity $assignee) => $assignee->id, $assignees);
        $uniqueIds = array_unique($inboxIds);
        $ids = array_values($uniqueIds);

        $inboxes = LockedNamedInboxResolver::among($ids)->resolve();

        return [...$inboxes->map(fn (Inbox $inbox) => self::nameOf($inbox))];
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(IdListPage $page): CursorPage
    {
        $this->actors->actor();

        $inboxes = $this->inbox->namedOnPage($page)->locked()->many()->resolve();

        $shown = $inboxes->take($page->limit);

        $names = [...$shown->map(fn (Inbox $inbox) => self::nameOf($inbox))];

        return new CursorPage($names, $inboxes->count() > $page->limit ? $shown->last()?->id : null);
    }

    private static function nameOf(Inbox $inbox): AssigneeName
    {
        return new AssigneeName($inbox->assigneeIdentity(), $inbox->label);
    }
}

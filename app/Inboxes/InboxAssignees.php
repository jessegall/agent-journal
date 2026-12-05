<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\Contracts\CurrentActor;
use App\Assignments\Contracts\Assignee;
use App\Assignments\Contracts\AssigneeProvider;
use App\Assignments\CursorPage;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Inboxes\Models\Inbox;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\IdListPage;

/**
 * Core's inboxes as holders of work: any of them may receive work, and every signed-in actor sees them by their label.
 */
final readonly class InboxAssignees implements AssigneeProvider
{
    public function __construct(private CurrentActor $actors) {}

    /**
     * @throws AssigneeUnavailable
     */
    public function requireEligible(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        return Inbox::query()->named()->whereKey($recipient->id)->sharedLock()->firstOr(
            AssigneeUnavailable::throwing()->forActor($recipient),
        );
    }

    /**
     * @throws AssigneeUnavailable
     */
    public function requireExclusive(AssigneeIdentity $recipient): Assignee
    {
        $this->actors->actor();

        return Inbox::query()->named()->whereKey($recipient->id)->lockForUpdate()->firstOr(
            AssigneeUnavailable::throwing()->forActor($recipient),
        );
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

        $inboxes = Inbox::query()->named()->whereKey($ids)->oldestFirst()->get();

        return array_values($inboxes->map(fn (Inbox $inbox) => self::nameOf($inbox))->all());
    }

    /**
     * @return CursorPage<AssigneeName>
     */
    public function eligible(IdListPage $page): CursorPage
    {
        $this->actors->actor();

        $inboxes = Inbox::query()->named()
            ->when($page->afterId !== null, fn ($query) => $query->where('id', '>', $page->afterId))
            ->oldestFirst()
            ->limit($page->limit + 1)
            ->get();

        $shown = $inboxes->take($page->limit);

        $names = array_values($shown->map(fn (Inbox $inbox) => self::nameOf($inbox))->all());

        return new CursorPage($names, $inboxes->count() > $page->limit ? $shown->last()?->id : null);
    }

    private static function nameOf(Inbox $inbox): AssigneeName
    {
        return new AssigneeName($inbox->assigneeIdentity(), $inbox->label);
    }
}

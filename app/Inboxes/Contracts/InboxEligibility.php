<?php

declare(strict_types=1);

namespace App\Inboxes\Contracts;

use App\Actors\ActorReference;
use App\Messages\Enums\InboxPermission;

/**
 * Which users take part in inboxes and what each may do there; a disabled account takes part in none.
 */
interface InboxEligibility
{
    /**
     * Whether the user may use inboxes across the journal.
     */
    public function isAdmitted(ActorReference $user): bool;

    /**
     * Whether the user holds the inbox permission across the journal.
     */
    public function holds(ActorReference $user, InboxPermission $permission): bool;

    /**
     * The ids of the admitted users who may receive an invitation, by name, at most the given number, for candidate
     * search.
     *
     * @return list<string>
     */
    public function userIdsThatCanBeInvited(int $limit): array;
}

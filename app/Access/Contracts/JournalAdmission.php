<?php

declare(strict_types=1);

namespace App\Access\Contracts;

use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Bus\Exceptions\ConsoleOwnerMissing;

/**
 * Who may join the journal, and the owner it admits for work no one signed in for. Core owns it; Access fills it.
 */
interface JournalAdmission
{
    /**
     * Whether the actor may use the journal at all.
     */
    public function admits(Actor $actor): bool;

    /**
     * Whether the actor is a user whose account is enabled, so it takes part in the inboxes it is in.
     */
    public function admitsToInboxes(Actor $actor): bool;

    /**
     * Whether the actor is the configured owner; a journal with no owner yet has none.
     */
    public function isOwner(ActorReference $actor): bool;

    /**
     * The configured owner, for work such as a console command that no signed-in user starts.
     *
     * @throws ConsoleOwnerMissing
     */
    public function owner(): ActorReference;
}

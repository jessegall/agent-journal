<?php

declare(strict_types=1);

namespace App\Engine\Actors;

/**
 * The journal as an actor: one for the whole installation, which writes what no user or agent wrote, such as the message
 * of an automation. Only the journal's own code acts as it, through actingAsJournal() of the current actor.
 */
final readonly class JournalActor
{
    /**
     * Its id, the same in every installation.
     */
    public const string ID = '0000000000000000000000jrn1';

    /**
     * Whether the id is that of the journal.
     */
    public static function hasId(string $actorId): bool
    {
        return $actorId === self::ID;
    }
}

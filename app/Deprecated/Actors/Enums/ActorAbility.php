<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Enums;

use App\Deprecated\Actors\ActorReference;

/**
 * What an actor may do: the one place that says which kind of actor holds which ability, so code asks the ability
 * and never the kind.
 *
 * @deprecated
 */
enum ActorAbility
{
    /**
     * Writes a profile's scripts through the script editor it is bound to, never directly.
     */
    case EditsScriptsThroughBinding;

    /**
     * Reads every message, not only those of the inboxes it is in.
     */
    case ReadsEveryMessage;

    /**
     * Works in agent sessions, which can be woken and whose profile decides how it reads.
     */
    case WorksInSessions;

    case UsesInboxInBrowser;

    public function isHeldBy(ActorReference $actor): bool
    {
        return match ($this) {
            self::EditsScriptsThroughBinding => $actor->isAgent(),
            self::ReadsEveryMessage => ! $actor->isAgent(),
            self::WorksInSessions => $actor->isAgent(),
            self::UsesInboxInBrowser => $actor->isUser(),
        };
    }
}

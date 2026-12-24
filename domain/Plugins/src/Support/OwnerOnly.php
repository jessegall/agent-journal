<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Exceptions\PluginRefused;

/**
 * Lets only an owner of the journal approve a plugin or switch it: never an agent, never another user.
 */
final readonly class OwnerOnly
{
    /**
     * Refuses the actor unless it is a user who owns the journal.
     */
    public static function assert(Actor $actor): void
    {
        if (! app(JournalOwners::class)->includes($actor)) {
            throw PluginRefused::notOwner();
        }
    }
}

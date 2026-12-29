<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\ResultRecipients;

/**
 * A check run is read by the owners of the journal and by who started it while they still work there; only an owner
 * runs it again.
 */
#[DecidesForUsers]
final class PluginCheckRunPolicy
{
    public function __construct(private ResultRecipients $recipients, private JournalOwners $owners) {}

    /**
     * Whether the actor may read the run and its findings.
     */
    public function view(Actor $actor, PluginCheckRun $run): bool
    {
        return $this->recipients->mayRead($actor->actorId(), $run);
    }

    /**
     * Whether the actor may cancel the run or start it again.
     */
    public function update(Actor $actor, PluginCheckRun $run): bool
    {
        return $this->owners->includes($actor);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Models\Plugin;

/**
 * A plugin, its releases and its projects are the business of the journal's owners alone.
 */
final class PluginPolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may read the plugin and its releases.
     */
    public function view(Actor $actor, Plugin $plugin): bool
    {
        return $this->owners->includes($actor);
    }

    /**
     * Whether the actor may add a plugin or a release.
     */
    public function create(Actor $actor): bool
    {
        return $this->owners->includes($actor);
    }

    /**
     * Whether the actor may approve or revoke its releases and switch it for projects.
     */
    public function update(Actor $actor, Plugin $plugin): bool
    {
        return $this->owners->includes($actor);
    }

    /**
     * Whether the actor may delete the plugin and its installed data.
     */
    public function delete(Actor $actor, Plugin $plugin): bool
    {
        return $this->owners->includes($actor);
    }
}

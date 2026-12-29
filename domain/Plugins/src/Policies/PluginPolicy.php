<?php

declare(strict_types=1);

namespace Domain\Plugins\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\JournalOwners;
use Domain\Plugins\Models\Plugin;
use Illuminate\Auth\Access\Response;

/**
 * A plugin, its releases and its projects are the business of the journal's owners alone.
 */
#[DecidesForUsers]
final class PluginPolicy
{
    public function __construct(private JournalOwners $owners) {}

    /**
     * Whether the actor may read the plugin and its releases.
     */
    public function view(Actor $actor, Plugin $plugin): Response
    {
        return $this->answerTo($actor);
    }

    /**
     * Whether the actor may add a plugin or a release.
     */
    public function create(Actor $actor): Response
    {
        return $this->answerTo($actor);
    }

    /**
     * Whether the actor may approve or revoke its releases and switch it for projects.
     */
    public function update(Actor $actor, Plugin $plugin): Response
    {
        return $this->answerTo($actor);
    }

    /**
     * Whether the actor may delete the plugin and its installed data.
     */
    public function delete(Actor $actor, Plugin $plugin): Response
    {
        return $this->answerTo($actor);
    }

    /**
     * Yes for an owner of the journal; for anyone else a no that names how to ask an owner.
     */
    private function answerTo(Actor $actor): Response
    {
        if ($this->owners->includes($actor)) {
            return Response::allow();
        }

        return Response::deny(__('plugins.refused.owner_only'));
    }
}

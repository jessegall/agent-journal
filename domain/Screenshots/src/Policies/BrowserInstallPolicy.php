<?php

declare(strict_types=1);

namespace Domain\Screenshots\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Screenshots\Models\BrowserInstall;

/**
 * Who sees the chat sees the browser it asked for; only a user installs it, never an agent.
 */
final readonly class BrowserInstallPolicy
{
    public function __construct(private InboxesApi $inboxes, private UserActorType $users) {}

    /**
     * Whether the actor may see it.
     */
    public function view(Actor $actor, BrowserInstall $install): bool
    {
        return $this->inboxes->exists(InboxFilters::visibleTo($actor)->only($install->inbox_id));
    }

    /**
     * Whether the actor may install it.
     */
    public function update(Actor $actor, BrowserInstall $install): bool
    {
        return $this->users->includes($actor) && $this->view($actor, $install);
    }
}

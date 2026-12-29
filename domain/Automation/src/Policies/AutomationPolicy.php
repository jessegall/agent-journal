<?php

declare(strict_types=1);

namespace Domain\Automation\Policies;

use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\HomeAccess;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;

/**
 * An automation is seen by who may read the record it stands in, and changed by who may write there. The agent that set
 * it from another chat of its user may do both. The hidden one of a draft is reached only through that draft.
 */
#[DecidesForUsers]
#[Scoped]
final readonly class AutomationPolicy
{
    public function __construct(
        private PlaceAccessRegistry $places,
        private CurrentInbox $inbox,
        private HomeAccess $access,
        private UserPermissions $permissions,
    ) {}

    /**
     * A creation can name a home the actor may write in.
     */
    public function create(Actor $actor): bool
    {
        return $this->inbox->id()
            ->map(RecordReference::to(Inbox::class, ?))
            ->filter($this->places->mayWrite($actor, ?))
            ->isDefined();
    }

    /**
     * Whether the actor may see the automation.
     */
    public function view(Actor $actor, Automation $automation): bool
    {
        if ($automation->isTrial()) {
            return false;
        }

        return $this->update($actor, $automation)
            || $this->places->mayRead($actor, $automation->homeReference());
    }

    /**
     * Whether the actor may change the automation or switch it on and off.
     */
    public function update(Actor $actor, Automation $automation): bool
    {
        if ($automation->isTrial()) {
            return false;
        }

        return $this->permissions->coversAll($actor) || $this->access->mayWrite($actor, $automation);
    }

    /**
     * Whether the actor may delete the automation.
     */
    public function delete(Actor $actor, Automation $automation): bool
    {
        return $this->update($actor, $automation);
    }
}

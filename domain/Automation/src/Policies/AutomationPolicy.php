<?php

declare(strict_types=1);

namespace Domain\Automation\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Records\RecordReference;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\PlaceAccessRegistry;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * An automation is seen by who may read the record it stands in, and changed by who may write there.
 */
final readonly class AutomationPolicy
{
    public function __construct(private PlaceAccessRegistry $places, private CurrentInbox $inbox) {}

    /** A creation can name a home the actor may write in. */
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
        return $this->places->mayRead($actor, $automation->placeReference());
    }

    /**
     * Whether the actor may change the automation or switch it on and off.
     */
    public function update(Actor $actor, Automation $automation): bool
    {
        return $this->places->mayWrite($actor, $automation->placeReference());
    }

    /**
     * Whether the actor may delete the automation.
     */
    public function delete(Actor $actor, Automation $automation): bool
    {
        return $this->update($actor, $automation);
    }
}

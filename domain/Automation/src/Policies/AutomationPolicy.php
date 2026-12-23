<?php

declare(strict_types=1);

namespace Domain\Automation\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\PlaceAccessRegistry;

/**
 * An automation is seen by who may read the record it stands in, and changed by who may write there.
 */
final readonly class AutomationPolicy
{
    public function __construct(private PlaceAccessRegistry $places) {}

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

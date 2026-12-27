<?php

declare(strict_types=1);

namespace Domain\Automation\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Automation\Models\AutomationDraft;
use Domain\Automation\Support\DraftAccess;

/**
 * A draft is seen by who may read the record it stands in, and changed by who may write there. The agent that made it
 * from another chat of its user may do both.
 */
final readonly class AutomationDraftPolicy
{
    public function __construct(private AutomationPolicy $automations, private DraftAccess $access) {}

    /**
     * Whether the actor may start a draft in the chat it works in.
     */
    public function create(Actor $actor): bool
    {
        return $this->automations->create($actor);
    }

    /**
     * Whether the actor may see the draft.
     */
    public function view(Actor $actor, AutomationDraft $draft): bool
    {
        return $this->access->mayRead($actor, $draft);
    }

    /**
     * Whether the actor may change the draft, try it or turn it on.
     */
    public function update(Actor $actor, AutomationDraft $draft): bool
    {
        return $this->access->mayChange($actor, $draft);
    }

    /**
     * Whether the actor may delete the draft.
     */
    public function delete(Actor $actor, AutomationDraft $draft): bool
    {
        return $this->access->mayChange($actor, $draft);
    }
}

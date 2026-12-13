<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\Commands\DockRecord\DockRecordCommand;
use Domain\Chat\Docking\DockablePlan;
use Domain\Core\Agents\CurrentInbox;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Events\PlanUpdated;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;

/**
 * Docks a plan that was just started in the chat the starting agent works in.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
final readonly class DockPlan
{
    public function __construct(private CommandBus $commands, private CurrentInbox $currentInbox) {}

    /**
     * Offers the plan to the dock of the agent's chat when it moved to started; nothing for any other change.
     */
    public function handle(PlanUpdated $updated): void
    {
        $isStart = $updated->status === PlanStatus::Started->value && $updated->previousStatus !== PlanStatus::Started->value;

        if (! $isStart) {
            return;
        }

        $dockable = new DockablePlan($updated->planId);

        foreach ($this->currentInbox->id() as $inboxId) {
            $this->commands->dispatch(new DockRecordCommand($inboxId, $dockable));
        }
    }
}

<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Plans\Docking\DockablePlan;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;

/**
 * Docks a plan that started in the chat its agent works in, and takes an ended plan out of every dock.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UpdatePlanDock implements DisplayOnly, Job
{
    public function __construct(
        public string $planId,
        public PlanStatus $previousStatus,
        public PlanStatus $status,
    ) {}

    /**
     * Docks or closes the plan's card by how its status changed; nothing for any other change.
     */
    public function handle(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        if ($this->status->isEnded()) {
            $chat->undock(RecordReference::to(Plan::class, $this->planId));

            return;
        }

        if ($this->hasStarted()) {
            $this->dockIn($chat, $currentInbox);
        }
    }

    /**
     * Whether it has started.
     */
    private function hasStarted(): bool
    {
        return $this->status->is(PlanStatus::Started) && $this->previousStatus->isNot(PlanStatus::Started);
    }

    /**
     * Docks the plan in the chat its agent works in; nothing for a change made outside a chat.
     */
    private function dockIn(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        foreach ($currentInbox->id() as $inboxId) {
            $chat->dock($inboxId, new DockablePlan($this->planId));
        }
    }
}

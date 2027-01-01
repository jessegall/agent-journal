<?php

declare(strict_types=1);

namespace Domain\Plans\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Agents\Contracts\CurrentInbox;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;

/**
 * Docks a plan that awaits approval or started in the chat of its agent's user, and takes an ended plan out of every
 * dock.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UpdatePlanDock implements Job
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
            $chat->undockRecord(RecordReference::to(Plan::class, $this->planId));

            return;
        }

        if ($this->isNow(PlanStatus::AwaitingApproval) || $this->isNow(PlanStatus::Started)) {
            $this->dockIn($chat, $currentInbox);
        }
    }

    /**
     * Whether it came in the status with this change.
     */
    private function isNow(PlanStatus $status): bool
    {
        return $this->status->is($status) && $this->previousStatus->isNot($status);
    }

    /**
     * Docks the plan in the chat of its agent's user, one that awaits approval also when its card was closed before;
     * nothing for a change made outside a chat.
     */
    private function dockIn(ChatApi $chat, CurrentInbox $currentInbox): void
    {
        $record = RecordReference::to(Plan::class, $this->planId);

        foreach ($currentInbox->shownId() as $inboxId) {
            if ($this->status->is(PlanStatus::AwaitingApproval)) {
                $chat->createDockItem($inboxId, $record);
            } else {
                $chat->dockRecord($inboxId, $record);
            }
        }
    }
}

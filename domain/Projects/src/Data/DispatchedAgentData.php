<?php

declare(strict_types=1);

namespace Domain\Projects\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;

/**
 * The receipt agents_dispatch answers with: the subagent's and the parent's numbers, the inbox of the assignment and
 * where the subagent works.
 */
final class DispatchedAgentData extends JournalData
{
    public function __construct(
        public readonly int $agent,
        public readonly int $parent,
        public readonly string $inboxId,
        public readonly string $projectId,
        public readonly string $checkoutId,
        public readonly DispatchMode $workspaceMode,
        public readonly bool $readOnly,
        public readonly ProjectCheckoutStatus $status,
        public readonly string $branchAtStart,
    ) {}

    /**
     * The receipt of the subagent working in the checkout for the parent.
     */
    public static function of(Agent $child, Agent $parent, ProjectCheckout $checkout, string $inboxId): self
    {
        $mode = DispatchMode::Worktree;

        if ($checkout->isReadOnly()) {
            $mode = DispatchMode::Direct;
        }

        return new self(
            $child->number,
            $parent->number,
            $inboxId,
            $checkout->project_id,
            $checkout->id,
            $mode,
            $checkout->isReadOnly(),
            $checkout->status,
            $checkout->branch,
        );
    }
}

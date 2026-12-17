<?php

declare(strict_types=1);

namespace Domain\Dispatch\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Models\Agent;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Resources\ProjectCheckoutResource;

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
        public readonly DispatchMode $workspaceMode,
        public readonly bool $readOnly,
        public readonly ProjectCheckoutResource $checkout,
    ) {}

    /**
     * The receipt of the subagent working in the checkout for the parent, in the mode it was given.
     */
    public static function of(
        Agent $child,
        Agent $parent,
        ProjectCheckoutResource $checkout,
        DispatchMode $mode,
        string $inboxId,
    ): self {
        return new self(
            $child->number,
            $parent->number,
            $inboxId,
            $mode,
            $mode->is(DispatchMode::Direct),
            $checkout,
        );
    }

    /**
     * The receipt of an earlier dispatch, whose mode its checkout tells: a share to read or a copy of its own.
     */
    public static function ofEarlier(Agent $child, Agent $parent, ProjectCheckout $checkout, string $inboxId): self
    {
        $mode = DispatchMode::Worktree;

        if ($checkout->isReadOnly()) {
            $mode = DispatchMode::Direct;
        }

        return self::of($child, $parent, $checkout->asResource(), $mode, $inboxId);
    }
}

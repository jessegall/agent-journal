<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Projects\Enums\DispatchMode;
use Domain\Projects\Resources\ProjectCheckoutResource;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The receipt agents_dispatch answers with: the subagent's and the parent's numbers, the inbox of the assignment and
 * where the subagent works.
 */
final class DispatchedAgentData extends JournalData
{
    public function __construct(
        public readonly int $agent,
        public readonly int $parent,
        #[Ulid]
        public readonly string $inboxId,
        public readonly DispatchMode $workspaceMode,
        public readonly bool $isReadOnly,
        public readonly ProjectCheckoutResource $checkout,
    ) {}

    /**
     * The receipt of the subagent working in the checkout for the parent, in the mode it was given.
     */
    public static function of(
        AgentContract $child,
        AgentContract $parent,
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
     * The receipt of an earlier dispatch, with the mode of its checkout: a share to read or a copy of its own.
     */
    public static function ofAssignment(
        AgentContract $child,
        AgentContract $parent,
        ProjectCheckoutResource $checkout,
        string $inboxId,
    ): self {
        $mode = DispatchMode::Worktree;

        if ($checkout->isReadOnly) {
            $mode = DispatchMode::Direct;
        }

        return self::of($child, $parent, $checkout, $mode, $inboxId);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Enums\DispatchMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The receipt agents_dispatch answers with: the ids of the subagent and its parent, the inbox of the assignment and
 * where the subagent works.
 */
final class DispatchedAgentData extends JournalData
{
    /**
     * @param  string  $agentId
     * @param  string  $name
     * @param  string  $parentId
     * @param  string  $inboxId
     * @param  DispatchMode  $workspaceMode
     * @param  bool  $isReadOnly
     * @param  Option<ProjectCheckoutContract>  $checkout  the project folder it works in; none when its parent works in none
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly string $name,
        #[Ulid]
        public readonly string $parentId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly DispatchMode $workspaceMode,
        public readonly bool $isReadOnly,
        public readonly Option $checkout,
    ) {}

    /**
     * The receipt of the subagent working in the checkout for the parent, in the mode it was given.
     *
     * @param  AgentContract  $child
     * @param  AgentContract  $parent
     * @param  Option<ProjectCheckoutContract>  $checkout
     * @param  DispatchMode  $mode
     * @param  string  $inboxId
     * @return self
     */
    public static function of(
        AgentContract $child,
        AgentContract $parent,
        Option $checkout,
        DispatchMode $mode,
        string $inboxId,
    ): self {
        return new self(
            $child->id,
            $child->name,
            $parent->id,
            $inboxId,
            $mode,
            $mode->is(DispatchMode::Direct),
            $checkout,
        );
    }

    /**
     * The receipt of an earlier dispatch, with the mode of its checkout: a share to read or a copy of its own.
     *
     * @param  AgentContract  $child
     * @param  AgentContract  $parent
     * @param  Option<ProjectCheckoutContract>  $checkout
     * @param  string  $inboxId
     * @return self
     */
    public static function ofAssignment(
        AgentContract $child,
        AgentContract $parent,
        Option $checkout,
        string $inboxId,
    ): self {
        $isWriter = $checkout->filterNot(
            static fn (ProjectCheckoutContract $held): bool => $held->isReadOnly,
        )->isDefined();

        $mode = $isWriter ? DispatchMode::Worktree : DispatchMode::Direct;

        return self::of($child, $parent, $checkout, $mode, $inboxId);
    }
}

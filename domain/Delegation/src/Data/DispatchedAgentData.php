<?php

declare(strict_types=1);

namespace Domain\Delegation\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\Contracts\AgentAssignmentContract;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\AgentChoice;
use Domain\Projects\Contracts\ProjectCheckoutContract;
use Domain\Projects\Enums\WorkspaceMode;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * The receipt agents_dispatch answers with: the ids of the child agent and its parent, the inbox of the assignment,
 * where the child agent works and what it was started on.
 */
final class DispatchedAgentData extends JournalData
{
    /**
     * @param  string  $agentId
     * @param  string  $name
     * @param  string  $parentId
     * @param  string  $inboxId
     * @param  WorkspaceMode  $workspaceMode
     * @param  bool  $isReadOnly
     * @param  Option<ProjectCheckoutContract>  $checkout  the project folder it works in; none when its parent works in none
     * @param  Option<string>  $provider  whose agent it is; none when that is not known
     * @param  Option<string>  $model
     * @param  Option<string>  $effort
     * @param  Option<string>  $placement  why it went to the machine it is on; none when it was given no machine
     */
    public function __construct(
        #[Ulid]
        public readonly string $agentId,
        public readonly string $name,
        #[Ulid]
        public readonly string $parentId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly WorkspaceMode $workspaceMode,
        public readonly bool $isReadOnly,
        public readonly Option $checkout,
        public readonly Option $provider,
        public readonly Option $model,
        public readonly Option $effort,
        public readonly Option $placement = new None(),
    ) {}

    /**
     * The receipt of the child agent working in the checkout for the parent, on what it was started with.
     *
     * @param  AgentContract  $child
     * @param  AgentContract  $parent
     * @param  Option<ProjectCheckoutContract>  $checkout
     * @param  WorkspaceMode  $mode
     * @param  string  $inboxId
     * @param  AgentChoice  $choice
     * @param  Option<string>  $placement
     * @return self
     */
    public static function of(
        AgentContract $child,
        AgentContract $parent,
        Option $checkout,
        WorkspaceMode $mode,
        string $inboxId,
        AgentChoice $choice,
        Option $placement = new None(),
    ): self {
        return new self(
            $child->id,
            $child->name,
            $parent->id,
            $inboxId,
            $mode,
            $mode->is(WorkspaceMode::Direct),
            $checkout,
            new Some($choice->driver->key()),
            new Some($choice->model),
            new Some($choice->effort),
            $placement,
        );
    }

    /**
     * The receipt of an earlier dispatch, as it was kept; of one from before the journal kept its mode, that of its
     * checkout.
     *
     * @param  AgentContract  $child
     * @param  AgentContract  $parent
     * @param  Option<ProjectCheckoutContract>  $checkout
     * @param  AgentAssignmentContract  $assignment
     * @return self
     */
    public static function ofAssignment(
        AgentContract $child,
        AgentContract $parent,
        Option $checkout,
        AgentAssignmentContract $assignment,
    ): self {
        $mode = $assignment->workspaceMode
            ->map(WorkspaceMode::from(...))
            ->getOrCall(static fn (): WorkspaceMode => self::modeOf($checkout));

        return new self(
            $child->id,
            $child->name,
            $parent->id,
            $assignment->inboxId,
            $mode,
            $mode->is(WorkspaceMode::Direct),
            $checkout,
            $assignment->provider,
            $assignment->model,
            $assignment->effort,
            $assignment->placement,
        );
    }

    /**
     * What the checkout says of the mode: a share to read or a copy of its own.
     *
     * @param  Option<ProjectCheckoutContract>  $checkout
     * @return WorkspaceMode
     */
    private static function modeOf(Option $checkout): WorkspaceMode
    {
        $isWriter = $checkout->filterNot(
            static fn (ProjectCheckoutContract $held): bool => $held->isReadOnly,
        )->isDefined();

        if ($isWriter) {
            return WorkspaceMode::Worktree;
        }

        return WorkspaceMode::Direct;
    }
}

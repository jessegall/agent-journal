<?php

declare(strict_types=1);

namespace Domain\Delegation\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A child agent the journal does not start, with what to do instead.
 */
final class DelegationRefused extends DomainRefusal
{
    /**
     * An image requires a server rather than a connected machine.
     */
    public static function machineHasNoImages(): self
    {
        return new self('machine_image', __('delegation.refused.machine_image'), 'image');
    }

    /**
     * A named commit was asked for in the parent's own checkout.
     */
    public static function commitNeedsCopy(): self
    {
        return new self('delegation.commit_needs_copy', __('delegation.refused.commit_needs_copy'));
    }

    /**
     * A connected machine always gives the agent a separate copy.
     */
    public static function machineNeedsCopy(): self
    {
        return new self('machine_needs_copy', __('delegation.refused.machine_needs_copy'), 'workspaceMode');
    }

    /**
     * Refuses more jobs than one call starts, or none.
     */
    public static function jobsCount(int $count, int $limit): self
    {
        $words = __('delegation.refused.jobs_count', [
            'count' => $count,
            'limit' => $limit,
        ]);

        return new self('delegation.jobs_count', $words, 'jobs');
    }

    /**
     * Refuses an automation outside a chat.
     */
    public static function needsChat(): self
    {
        return new self('delegation.chat_required', __('delegation.automation.needs_chat'));
    }

    /**
     * Refuses a parent the maker can no longer choose.
     */
    public static function parentUnavailable(): self
    {
        return new self('delegation.parent_unavailable', __('delegation.automation.parent_unavailable'));
    }

    /**
     * Refuses a profile no longer offered for a child agent.
     */
    public static function profileUnavailable(): self
    {
        return new self('delegation.profile_unavailable', __('delegation.automation.profile_unavailable'));
    }

    /**
     * Refuses a start outside a running turn.
     */
    public static function noLiveRun(): self
    {
        return new self('delegation.live_run', __('delegation.refused.live_run'));
    }

    /**
     * Refuses a named dispatch whose parent has no saved run to start from.
     */
    public static function noRunHistory(): self
    {
        return new self('delegation.no_run_history', __('delegation.refused.no_run_history'));
    }

    /**
     * Refuses a start the agent's own profile does not allow, with the reason and what to do.
     */
    public static function byProfile(string $reason): self
    {
        return new self('delegation.profile', $reason);
    }

    /**
     * Refuses a start for an agent on the user's machine whose terminal the journal cannot reach.
     */
    public static function terminalAway(): self
    {
        return new self('delegation.terminal_away', __('delegation.refused.terminal_away'));
    }

    /**
     * Refuses a repeated request whose child agent was deleted.
     */
    public static function assignmentGone(): self
    {
        return new self(
            'delegation.assignment_gone',
            __('delegation.refused.assignment_gone'),
            nextStep: __('delegation.prompts.refused.assignment_gone'),
        );
    }

    /**
     * Refuses a start for a task while the journal keeps no tasks.
     */
    public static function noTasks(): self
    {
        return new self('delegation.tasks', __('delegation.refused.tasks'));
    }

    /**
     * Refuses a child agent that changes files in the parent's own folder.
     */
    public static function writerNeedsTree(): self
    {
        return new self('delegation.writer_needs_tree', __('delegation.refused.writer_needs_tree'));
    }
}

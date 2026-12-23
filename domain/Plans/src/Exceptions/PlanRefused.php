<?php

declare(strict_types=1);

namespace Domain\Plans\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a plan is refused.
 */
final class PlanRefused extends DomainRefusal
{
    /**
     * The refusal for moving a plan that has ended to another status.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('plan.ended', __('plans.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for an agent that approves a plan.
     */
    public static function onlyUsersApprove(int $number): self
    {
        return new self('plan.only_users_approve', __('plans.refused.only_users_approve', ['number' => $number]));
    }

    /**
     * The refusal for a step the plan's status does not lead to.
     */
    public static function noSuchStep(int $number, string $status, string $next): self
    {
        return new self('plan.no_such_step', __('plans.refused.no_such_step', [
            'number' => $number,
            'status' => $status,
            'next' => $next,
        ]));
    }

    /**
     * The refusal for changing a plan that a user looks at or approved.
     */
    public static function notDraft(int $number, string $status): self
    {
        return new self('plan.not_draft', __('plans.refused.not_draft', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for adding a task the plan holds already.
     */
    public static function taskAlreadyPlanned(int $number, string $taskId): self
    {
        return new self('plan.task_already_planned', __('plans.refused.task_already_planned', [
            'task_id' => $taskId,
            'number' => $number,
        ]));
    }

    /**
     * The refusal for removing a task the plan does not hold.
     */
    public static function taskNotPlanned(int $number, string $taskId): self
    {
        return new self('plan.task_not_planned', __('plans.refused.task_not_planned', [
            'task_id' => $taskId,
            'number' => $number,
        ]));
    }
}

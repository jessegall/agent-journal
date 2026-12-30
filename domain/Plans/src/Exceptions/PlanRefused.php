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

    /**
     * The refusal for a yes given or taken back by anyone but the signed-in user.
     */
    public static function onlyUsersDecide(): self
    {
        return new self('plan.only_users_decide', __('plans.refused.only_users_decide'));
    }

    /**
     * The refusal for a yes about a record the user does not see.
     */
    public static function approvalRecordMissing(): self
    {
        return new self('plan.approval_record_missing', __('plans.refused.approval_record_missing'));
    }

    /**
     * The refusal for a yes nobody gave.
     */
    public static function approvalUnknown(): self
    {
        return new self('plan.approval_unknown', __('plans.refused.approval_unknown'));
    }

    /**
     * The refusal for a yes that was taken back.
     */
    public static function approvalWithdrawn(): self
    {
        return new self('plan.approval_withdrawn', __('plans.refused.approval_withdrawn'));
    }

    /**
     * The refusal for a yes that does not belong to this plan.
     */
    public static function approvalUsed(): self
    {
        return new self('plan.approval_used', __('plans.refused.approval_used'));
    }

    /**
     * The refusal for a yes about another record.
     */
    public static function approvalOfAnotherRecord(): self
    {
        return new self('plan.approval_of_another_record', __('plans.refused.approval_of_another_record'));
    }

    /**
     * The refusal for an agent that may not work on the record of the yes.
     */
    public static function approvalNotForAgent(): self
    {
        return new self('plan.approval_not_for_agent', __('plans.refused.approval_not_for_agent'));
    }

    /**
     * The refusal for an agent that takes a yes back.
     */
    public static function onlyUsersTakeBack(): self
    {
        return new self('plan.only_users_take_back', __('plans.refused.only_users_take_back'));
    }

    /**
     * The refusal for a yes of a user who is gone.
     */
    public static function approvalGiverGone(): self
    {
        return new self('plan.approval_giver_gone', __('plans.refused.approval_giver_gone'));
    }
}

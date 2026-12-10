<?php

declare(strict_types=1);

namespace Domain\Plans\Exceptions;

use RuntimeException;

/**
 * A plan refused a change, with the refusal code a caller answers by.
 */
final class PlanRefused extends RuntimeException
{
    private function __construct(public readonly string $refusal, string $message)
    {
        parent::__construct($message);
    }

    /**
     * The refusal for a title that is empty or too long.
     */
    public static function invalidTitle(string $title): self
    {
        return new self('plan.invalid_title', "A title holds 1 to 200 characters, not \"{$title}\".");
    }

    /**
     * The refusal for moving a plan that has ended to another status.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('plan.ended', "Plan {$number} has ended; it cannot move to {$status}.");
    }

    /**
     * The refusal for adding a task the plan holds already.
     */
    public static function taskAlreadyPlanned(int $number, string $taskId): self
    {
        return new self('plan.task_already_planned', "Task {$taskId} is in plan {$number} already.");
    }

    /**
     * The refusal for removing a task the plan does not hold.
     */
    public static function taskNotPlanned(int $number, string $taskId): self
    {
        return new self('plan.task_not_planned', "Task {$taskId} is not in plan {$number}.");
    }
}

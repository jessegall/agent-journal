<?php

declare(strict_types=1);

namespace Domain\Tasks\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Tasks\Dto\TaskHold;
use Domain\Tasks\Enums\TaskHolding;
use Domain\Tasks\Models\Task;

/**
 * Thrown when a change to a task is refused.
 */
final class TaskRefused extends DomainRefusal
{
    /**
     * The refusal for an explicit chat the maker cannot write in.
     */
    public static function chatUnavailable(): self
    {
        return new self('task.chat_unavailable', __('tasks.refused.chat_unavailable'));
    }

    /**
     * The refusal for moving a task that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('task.ended', __('tasks.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for giving a priority to a task whose priority another domain decides, with the line that says so.
     */
    public static function priorityDecided(string $line): self
    {
        return new self('task.priority_decided', $line);
    }

    /**
     * The refusal for waiting for the answer to a message another actor wrote.
     */
    public static function strangeMessage(int $number): self
    {
        return new self('task.strange_message', __('tasks.refused.strange_message', ['number' => $number]));
    }

    /**
     * The refusal for waiting for the answer to a message that asks for none.
     */
    public static function messageAsksNothing(int $number): self
    {
        return new self('task.message_asks_nothing', __('tasks.refused.message_asks_nothing', ['number' => $number]));
    }

    /**
     * The refusal for changing a task another actor has.
     */
    public static function heldByAnother(string $label, string $holder): self
    {
        return new self(
            'task.held_by_another',
            __('tasks.refused.held_by_another', [
                'task' => $label,
                'holder' => $holder,
            ]),
            nextStep: self::heldByAnotherPrompt($holder),
        );
    }

    /**
     * The refusal for changing a task nobody has: it is started first, or it waits for a user when who had it is gone.
     */
    public static function untaken(Task $task): self
    {
        if ($task->holding->is(TaskHolding::Lost)) {
            return new self('task.needs_holder', __('tasks.refused.needs_holder', ['number' => $task->number]));
        }

        return new self('task.start_first', __('tasks.refused.start_first', ['number' => $task->number]));
    }

    /**
     * The refusal for taking a task that is not open.
     */
    public static function notOpen(int $number, string $status): self
    {
        return new self('task.not_open', __('tasks.refused.not_open', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for an agent that hands on or deletes a task it has from an agent above it.
     */
    public static function givenFromAbove(int $number): self
    {
        return new self('task.given_from_above', __('tasks.refused.given_from_above', ['number' => $number]));
    }

    /**
     * The refusal for starting a task or marking it done while another domain holds it back, with its reason.
     */
    public static function heldBack(TaskHold $hold): self
    {
        return new self('task.held_back', $hold->reason, nextStep: $hold->nextStep);
    }

    /**
     * The refusal for leaving a blocked task to anyone.
     */
    public static function blocked(int $number): self
    {
        return new self('task.blocked', __('tasks.refused.blocked', ['number' => $number]));
    }

    /**
     * The refusal for giving a task to an agent or user that is not there.
     */
    public static function receiverGone(): self
    {
        return new self(
            'task.receiver_gone',
            __('tasks.refused.receiver_gone'),
            nextStep: __('tasks.prompts.refused.receiver_gone'),
        );
    }

    /**
     * The refusal for giving a task to a child agent whose work is over.
     */
    public static function receiverDone(string $name): self
    {
        return new self('task.receiver_done', __('tasks.refused.receiver_done', ['name' => $name]));
    }

    /**
     * The refusal for an agent that gives a task to the child agent of another agent.
     */
    public static function strangeChild(string $name, string $parent): self
    {
        return new self('task.strange_subagent', __('tasks.refused.strange_started_agent', [
            'name' => $name,
            'parent' => $parent,
        ]));
    }

    /**
     * The refusal for a project that is not there.
     */
    public static function projectGone(): self
    {
        return new self(
            'task.project_gone',
            __('tasks.refused.project_gone'),
            nextStep: __('tasks.prompts.refused.project_gone'),
        );
    }

    /**
     * The refusal for deleting a project while nobody chose where its unfinished tasks go.
     */
    public static function projectInUse(int $count): self
    {
        return new self('task.project_in_use', trans_choice('tasks.refused.project_in_use', $count));
    }

    /**
     * The refusal for an agent that takes a task of a project it does not work in, or hands one to a child agent there.
     */
    public static function otherProject(Task $task): self
    {
        return new self('task.other_project', __('tasks.refused.other_project', [
            'task' => $task->label(),
            'project' => $task->projectName(),
        ]));
    }

    /**
     * The refusal for taking a task nobody chose the project of yet.
     */
    public static function projectUnknown(int $number): self
    {
        return new self('task.project_unknown', __('tasks.refused.project_unknown', ['number' => $number]));
    }

    /**
     * An agent chose the projects of older tasks, or took that back.
     */
    public static function onlyUsers(): self
    {
        return new self('task.only_users', __('tasks.refused.only_users'));
    }

    /**
     * The refusal for an actor that is neither a user nor an agent that is there.
     */
    public static function strangeActor(): self
    {
        return new self('task.strange_actor', __('tasks.refused.strange_actor'));
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function tooManyWaits(int $limit): self
    {
        return new self('task.too_many_waits', __('tasks.refused.too_many_waits', ['limit' => $limit]));
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function unknownWait(string $text): self
    {
        return new self('task.unknown_wait', __('tasks.refused.unknown_wait', ['wait' => $text]));
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function alreadyOver(string $line): self
    {
        return new self('task.already_over', __('tasks.refused.already_over', ['line' => $line]));
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function circle(int $number): self
    {
        return new self('task.wait_circle', __('tasks.refused.wait_circle', ['number' => $number]));
    }

    /**
     * Refuses a check of a task without a project.
     */
    public static function checkNeedsProject(): self
    {
        return new self('task.check_needs_project', __('tasks.refused.check_needs_project'));
    }

    /**
     * Refuses a check asked for outside a chat, where nobody could approve it.
     */
    public static function checkNeedsChat(): self
    {
        return new self('task.check_needs_chat', __('tasks.refused.check_needs_chat'));
    }

    /**
     * Refuses a check where the folder cannot be read only.
     */
    public static function checkOnServerOnly(): self
    {
        return new self('task.check_on_server_only', __('tasks.refused.check_on_server_only'));
    }

    /**
     * Refuses a check the rules of the agent's profile do not allow, with why.
     */
    public static function checkNotAllowed(string $reason): self
    {
        return new self('task.check_not_allowed', $reason);
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function noCheckFolder(): self
    {
        return new self('task.no_check_folder', __('tasks.refused.no_check_folder'));
    }

    /**
     * The task cannot be blocked this way.
     */
    public static function needsReason(int $number): self
    {
        return new self('task.needs_reason', __('tasks.refused.needs_reason', ['number' => $number]));
    }

    /**
     * What the agent does next when another actor has the task.
     */
    private static function heldByAnotherPrompt(string $holder): string
    {
        return __('tasks.prompts.refused.held_by_another', ['holder' => $holder]);
    }
}

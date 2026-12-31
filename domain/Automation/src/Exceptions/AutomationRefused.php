<?php

declare(strict_types=1);

namespace Domain\Automation\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Carbon\CarbonImmutable;

/**
 * Thrown when a change to an automation is refused.
 */
final class AutomationRefused extends DomainRefusal
{
    /**
     * No installed domain has the example.
     */
    public static function exampleGone(): self
    {
        return new self('automation.example_gone', __('automation.use_example.gone'));
    }

    /**
     * A check's action can only start from a failed check.
     */
    public static function runCheck(): self
    {
        return new self('automation.run_check', __('automation.check.refused.run_check'));
    }

    /**
     * The chat has no agent that could make the automation.
     */
    public static function noAgent(): self
    {
        return new self('automation.no_agent', __('automation.refused.no_agent'), 'form');
    }

    /**
     * The shell rules of the agent refuse the command of its check.
     */
    public static function commandNotAllowed(string $reason): self
    {
        return new self('automation.command_not_allowed', $reason, 'form');
    }

    /**
     * An agent starts no check of a task by hand.
     */
    public static function startsByItself(): self
    {
        return new self('automation.starts_by_itself', __('automation.refused.starts_by_itself'), 'form');
    }

    /**
     * What a user turned off, only a user turns on.
     */
    public static function turnedOffByUser(): self
    {
        return new self('automation.turned_off_by_user', __('automation.refused.turned_off_by_user'), 'form');
    }

    /**
     * A command of an agent holds a letter its user would not see.
     */
    public static function hiddenCharacter(string $letter): self
    {
        $message = __('automation.refused.hidden_character', ['letter' => $letter]);

        return new self('automation.hidden_character', $message, 'form');
    }

    /**
     * The reach of the definition is not available to the editor.
     */
    public static function unavailableReach(): self
    {
        return new self('automation.unavailable_reach', __('automation.refused.unavailable_reach'), 'form');
    }

    /**
     * The agent or the user it works for cannot use one of the places, so nobody could approve the definition.
     */
    public static function unavailableToAgent(): self
    {
        return new self('automation.unavailable_to_agent', __('automation.refused.unavailable_to_agent'), 'form');
    }

    /**
     * The current definition cannot run without a human decision.
     */
    public static function decisionRequired(): self
    {
        return new self('automation.decision_required', __('automation.refused.decision_required'), 'form');
    }

    /**
     * A tool has no verified home for its automation.
     */
    public static function withoutHome(): self
    {
        return new self('automation.without_home', __('automation.refused.without_home'));
    }

    /**
     * A tool would reach beyond the verified home.
     */
    public static function outsideHome(): self
    {
        return new self('automation.outside_home', __('automation.refused.outside_home'));
    }

    /**
     * A tool names a chat the agent's own user does not take part in.
     */
    public static function notYourUsersChat(): self
    {
        return new self('automation.not_your_users_chat', __('automation.refused.not_your_users_chat'));
    }

    /**
     * The refusal for a change made on another version of the automation than it has now.
     */
    public static function changedMeanwhile(string $title): self
    {
        $message = __('automation.refused.changed_meanwhile', ['title' => $title]);

        return new self('automation.changed_meanwhile', $message);
    }

    /**
     * The refusal for a draft that was changed after the page or the agent read it.
     */
    public static function draftChanged(): self
    {
        return new self('automation.draft_changed', __('automation.refused.draft_changed'));
    }

    /**
     * The refusal for an agent that wants a draft of somebody else to run.
     */
    public static function draftOfSomeoneElse(): self
    {
        return new self('automation.draft_of_someone_else', __('automation.refused.draft_of_someone_else'));
    }

    /**
     * The refusal for an action whose domain is off, or was taken away.
     */
    public static function actionUnavailable(): self
    {
        return new self('automation.action_unavailable', __('automation.refused.action_unavailable'));
    }

    /**
     * The refusal for the work of someone who may no longer write where the automation stands.
     */
    public static function makerMayNotWrite(string $maker): self
    {
        $message = __('automation.refused.maker_may_not_write', ['maker' => $maker]);

        return new self('automation.maker_may_not_write', $message);
    }

    /**
     * The refusal for a phrase without a letter or a number, which nobody can say.
     */
    public static function nothingToSay(): self
    {
        return new self('automation.nothing_to_say', __('automation.refused.nothing_to_say'), 'trigger');
    }

    /**
     * The refusal for another run while one is not done yet.
     */
    public static function stillRunning(): self
    {
        return new self('automation.still_running', __('automation.refused.still_running'));
    }

    /**
     * The refusal for a run before the time its limit allows one again.
     */
    public static function limitReached(CarbonImmutable $startsAgainAt): self
    {
        $time = $startsAgainAt->isoFormat(__('automation.refused.limit_reached.iso_format'));
        $message = __('automation.refused.limit_reached', ['time' => $time]);

        return new self('automation.limit_reached', $message);
    }

    /**
     * The refusal for another run of an automation that runs once.
     */
    public static function usedOnce(): self
    {
        return new self('automation.used_once', __('automation.refused.used_once'));
    }

    /**
     * The refusal for a time that is over.
     */
    public static function timePassed(): self
    {
        return new self('automation.time_passed', __('automation.refused.time_passed'), 'trigger');
    }

    /**
     * The refusal for a time the clock skips, as summer time starts.
     */
    public static function timeSkipped(string $timezone): self
    {
        $message = __('automation.refused.time_skipped', ['timezone' => $timezone]);

        return new self('automation.time_skipped', $message, 'trigger');
    }
}

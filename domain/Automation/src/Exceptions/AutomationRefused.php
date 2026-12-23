<?php

declare(strict_types=1);

namespace Domain\Automation\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to an automation is refused.
 */
final class AutomationRefused extends DomainRefusal
{
    /**
     * The refusal for a change made on another version of the automation than it has now.
     */
    public static function changedMeanwhile(string $title): self
    {
        $message = __('automation.refused.changed_meanwhile', ['title' => $title]);

        return new self('automation.changed_meanwhile', $message);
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

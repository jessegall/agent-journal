<?php

declare(strict_types=1);

namespace Domain\Delegation\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A subagent the journal does not start, with what to do instead.
 */
final class DelegationRefused extends DomainRefusal
{
    /** Refuses an automation outside a chat. */
    public static function needsChat(): self
    {
        return new self('delegation.chat_required', __('delegation.automation.needs_chat'));
    }

    /** Refuses a parent the maker can no longer choose. */
    public static function parentUnavailable(): self
    {
        return new self('delegation.parent_unavailable', __('delegation.automation.parent_unavailable'));
    }

    /** Refuses a profile no longer offered for a subagent. */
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
     * Refuses a start for a profile whose driver has no account.
     */
    public static function noAccount(): self
    {
        return new self('delegation.account', __('delegation.refused.account'));
    }

    /**
     * Refuses a provider the journal does not have.
     *
     * @param  string  $provider
     * @param  list<string>  $providers
     * @return self
     */
    public static function unknownProvider(string $provider, array $providers): self
    {
        return new self('delegation.provider', __('delegation.refused.provider', [
            'provider' => $provider,
            'providers' => implode(', ', $providers),
        ]));
    }

    /**
     * Refuses a model that more than one provider runs, as the parent has to say which.
     *
     * @param  string  $model
     * @param  list<string>  $providers
     * @return self
     */
    public static function ambiguousModel(string $model, array $providers): self
    {
        return new self('delegation.ambiguous_model', __('delegation.refused.ambiguous_model', [
            'model' => $model,
            'providers' => implode(', ', $providers),
        ]));
    }

    /**
     * Refuses a model that no driver runs.
     *
     * @param  string  $model
     * @param  list<string>  $models
     * @return self
     */
    public static function unknownModel(string $model, array $models): self
    {
        return new self('delegation.model', __('delegation.refused.model', [
            'model' => $model,
            'models' => implode(', ', $models),
        ]));
    }

    /**
     * Refuses an effort the chosen model's driver does not have.
     *
     * @param  string  $effort
     * @param  list<string>  $efforts
     * @return self
     */
    public static function unknownEffort(string $effort, array $efforts): self
    {
        return new self('delegation.effort', __('delegation.refused.effort', [
            'effort' => $effort,
            'efforts' => implode(', ', $efforts),
        ]));
    }

    /**
     * Refuses arguments the tool does not take.
     */
    public static function unknownArguments(): self
    {
        return new self('delegation.arguments', __('delegation.refused.arguments'));
    }

    /**
     * Refuses a repeated request whose subagent was deleted.
     */
    public static function assignmentGone(): self
    {
        return new self('delegation.assignment_gone', __('delegation.refused.assignment_gone'));
    }

    /**
     * Refuses a start for a task while the journal keeps no tasks.
     */
    public static function noTasks(): self
    {
        return new self('delegation.tasks', __('delegation.refused.tasks'));
    }

    /**
     * Refuses a subagent that changes files in the parent's own folder.
     */
    public static function writerNeedsTree(): self
    {
        return new self('delegation.writer_needs_tree', __('delegation.refused.writer_needs_tree'));
    }
}

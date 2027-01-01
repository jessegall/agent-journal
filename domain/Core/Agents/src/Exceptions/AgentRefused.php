<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to an agent is refused.
 */
final class AgentRefused extends DomainRefusal
{
    /**
     * Refuses a record as the answer of a brief the agent was not given about it.
     */
    public static function briefNotFound(): self
    {
        return new self('agent.brief_not_found', __('agents.refused.brief_not_found'));
    }

    /**
     * Refuses dismissing an agent whose work is still in progress.
     */
    public static function cannotDismiss(): self
    {
        return new self('agent.cannot_dismiss', __('agents.refused.cannot_dismiss'));
    }

    /**
     * Refuses an actor id that no agent has, where an agent has to be named.
     */
    public static function noSuchAgent(string $actorId): self
    {
        return new self('agent.no_such_agent', __('agents.refused.no_such_agent', ['id' => $actorId]));
    }

    /**
     * Refuses stopping an agent the one who asks may not stop.
     */
    public static function cannotStop(): self
    {
        return new self('agent.cannot_stop', __('agents.refused.cannot_stop'));
    }

    /**
     * Refuses trying a start again for who may not write in its chat.
     */
    public static function cannotTryAgain(): self
    {
        return new self('agent.cannot_try_again', __('agents.refused.cannot_try_again'));
    }

    /**
     * Refuses a shell line that works out to more than is checked in one call.
     */
    public static function lineTooLarge(): self
    {
        return new self('agent.line_too_large', self::tooMuchRefusal());
    }

    /**
     * Refuses a clean-up requested by an agent that is not above the child agent.
     */
    public static function cleanUpFromOutside(string $name): self
    {
        return new self('agent.clean_up_by_other', __('agents.refused.clean_up_by_other', ['name' => $name]));
    }

    /**
     * Refuses a clean-up by force that no user requested.
     */
    public static function forceByAgent(): self
    {
        return new self('agent.force_by_agent', __('agents.refused.force_by_agent'));
    }

    /**
     * Refuses a change of what an agent may do that no user requested.
     */
    public static function switchByAgent(): self
    {
        return new self('agent.switch_by_agent', __('agents.refused.switch_by_agent'));
    }

    /**
     * Refuses switching on the errors of the journal for an agent while the journal is not developed.
     */
    public static function journalErrorsOutsideDevelopment(): self
    {
        return new self('agent.journal_errors_outside_development', __('agents.refused.journal_errors'));
    }

    /**
     * Refuses moving an agent to an account it cannot work on where it works now.
     */
    public static function accountUnusable(string $name, string $account): self
    {
        return new self('agent.account_unusable', __('agents.refused.account_unusable', [
            'name' => $name,
            'account' => $account,
        ]));
    }

    /**
     * Refuses stopping the processes of an agent that is not below the one that requests it.
     */
    public static function stopOfProcesses(string $name): self
    {
        return new self('agent.stop_of_processes', __('agents.refused.stop_of_processes', ['name' => $name]));
    }

    /**
     * Refuses a turn that stopped on an error nobody expected.
     */
    public static function turnBroken(): self
    {
        return new self('agent.turn_broken', __('agents.refused.turn_broken'));
    }

    /**
     * Refuses going on by itself after too many turns in a row that were cut off.
     */
    public static function cutOffTooOften(): self
    {
        return new self('agent.cut_off_too_often', __('agents.refused.cut_off_too_often'));
    }

    /**
     * Refuses deleting an agent a run keeps busy without force.
     */
    public static function busy(string $name, string $reason): self
    {
        return new self('agent.busy', __('agents.refused.busy', [
            'name' => $name,
            'reason' => $reason,
        ]));
    }

    /**
     * Refuses deleting a native child that is still running in its host's run.
     */
    public static function runningInHost(string $name): self
    {
        return new self('agent.running_in_host', __('agents.refused.running_in_host', ['name' => $name]));
    }

    /**
     * Refuses changing a native child, which its host's driver started with settings of its own.
     */
    public static function observedOnly(string $name): self
    {
        return new self('agent.observed_only', __('agents.refused.observed_only', ['name' => $name]));
    }

    /**
     * Refuses a turn about an inbox that names none.
     */
    public static function subjectWithoutInbox(): self
    {
        return new self('agent.subject_without_inbox', __('agents.refused.subject_without_inbox'));
    }

    /**
     * Refuses a wait of a native child: once it stops, the agent that started it gets its result, and nothing starts it
     * again.
     */
    public static function waitOfNativeAgent(): self
    {
        return new self(
            'agent.wait_of_native_subagent',
            __('agents.refused.wait_of_native_agent'),
            nextStep: __('agents.prompts.refused.wait_of_native_agent'),
        );
    }

    /**
     * Refuses a wait for a process the agent has not started in the background or that has ended.
     */
    public static function processNotRunning(string $processId): self
    {
        return new self(
            'agent.process_not_running',
            __('agents.refused.process_not_running', ['process' => $processId]),
            nextStep: __('agents.prompts.refused.process_not_running'),
        );
    }

    /**
     * Refuses to resume a delivery that is no longer waiting or changed since it was shown.
     */
    public static function deliveryChanged(): self
    {
        return new self('agent.delivery_changed', __('agents.refused.delivery_changed'));
    }

    /**
     * Refuses to make an agent the child agent of itself, or of a second parent.
     */
    public static function invalidParent(): self
    {
        return new self('agent.invalid_parent', __('agents.refused.invalid_parent'));
    }

    /**
     * Refuses a start on a named machine while no enabled part of the journal has machines.
     */
    public static function machinesUnavailable(): self
    {
        return new self('agent.machines_unavailable', __('agents.refused.machines_unavailable'));
    }

    /**
     * Refuses a start in a place that cannot take the agent, or that no enabled part of the journal has.
     */
    public static function placeUnavailable(): self
    {
        return new self('agent.place_unavailable', __('agents.refused.place_unavailable'));
    }

    /**
     * Refuses a start that no longer fits the agent, such as one on settings that changed meanwhile.
     */
    public static function startChanged(): self
    {
        return new self('agent.start_changed', __('agents.refused.start_changed'));
    }

    /**
     * Refuses a start on a provider without an account to run it on.
     */
    public static function withoutAccount(string $provider): self
    {
        return new self('agent.without_account', __('agents.refused.without_account', ['provider' => $provider]));
    }

    /**
     * Refuses a key used before for a request with other work.
     */
    public static function keyReused(): self
    {
        return new self('agent.key_reused', __('agents.refused.key_reused'));
    }

    /**
     * Refuses a message to several agents that names both agents and all child agents, or neither.
     */
    public static function recipientsUnclear(): self
    {
        return new self('agent.recipients_unclear', __('agents.refused.recipients_unclear'));
    }

    /**
     * Refuses a message to more agents than one call may start.
     */
    public static function tooManyRecipients(int $count, int $limit): self
    {
        return new self('agent.too_many_recipients', __('agents.refused.too_many_recipients', [
            'count' => $count,
            'limit' => $limit,
        ]));
    }

    /**
     * Refuses a message to the child agents of someone who is no agent.
     */
    public static function withoutChildren(): self
    {
        return new self('agent.without_subagents', __('agents.refused.without_started_agents'));
    }

    /**
     * Refuses a message to several agents for one that was dismissed.
     */
    public static function messageToDismissed(): self
    {
        return new self('agent.message_to_dismissed', __('agents.refused.message_to_dismissed'));
    }

    /**
     * What an agent reads when a line is too large to check.
     */
    private static function tooMuchRefusal(): string
    {
        return __('agents.prompts.too_much_to_check');
    }
}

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
     * Refuses changing a native child, which its host's program started with settings of its own.
     */
    public static function observedOnly(string $name): self
    {
        return new self('agent.observed_only', __('agents.refused.observed_only', ['name' => $name]));
    }

    /**
     * Refuses an actor that is an agent already.
     */
    public static function actorAlreadyUsed(string $actorId): self
    {
        return new self('agent.actor_already_used', __('agents.refused.actor_already_used', ['actor_id' => $actorId]));
    }

    /**
     * Refuses a turn about an inbox that names none.
     */
    public static function subjectWithoutInbox(): self
    {
        return new self('agent.subject_without_inbox', __('agents.refused.subject_without_inbox'));
    }

    /**
     * Refuses a wait for a command the agent has not started or that has ended.
     */
    public static function commandNotRunning(string $command): self
    {
        return new self(
            'agent.command_not_running',
            __('agents.refused.command_not_running', ['command' => $command]),
        );
    }

    /**
     * Refuses to move the delivery of waiting messages back to a step it passed.
     */
    public static function deliveryBackward(): self
    {
        return new self('agent.delivery_backward', __('agents.refused.delivery_backward'));
    }

    /**
     * Refuses to resume a delivery that is no longer waiting or changed since it was shown.
     */
    public static function deliveryChanged(): self
    {
        return new self('agent.delivery_changed', __('agents.refused.delivery_changed'));
    }

    /**
     * Refuses to make an agent the subagent of itself, or of a second parent.
     */
    public static function invalidParent(): self
    {
        return new self('agent.invalid_parent', __('agents.refused.invalid_parent'));
    }

    /**
     * Refuses a key used before for a request with other work.
     */
    public static function keyReused(): self
    {
        return new self('agent.key_reused', __('agents.refused.key_reused'));
    }
}

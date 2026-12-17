<?php

declare(strict_types=1);

namespace Domain\Profiles\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a change to a profile is refused.
 */
final class ProfileRefused extends DomainRefusal
{
    /**
     * @param  string  $field  the field of the profile's form the refusal is about
     */

    /**
     * The refusal for changing a profile the journal uses itself, which nobody is shown.
     */
    public static function hidden(): self
    {
        return new self('profile.hidden', __('profiles.refused.hidden'), 'name');
    }

    /**
     * Refuses to put an agent on a profile the journal uses itself by hand.
     */
    public static function addedToHidden(): self
    {
        return new self('profile.added_to_hidden', __('profiles.refused.added_to_hidden'));
    }

    /**
     * Refuses to move an agent off a profile the journal uses itself.
     */
    public static function agentOfHidden(): self
    {
        return new self('profile.agent_of_hidden', __('profiles.refused.agent_of_hidden'));
    }

    /**
     * Refuses a journal subagent the agent's profile does not allow, with the reason and what to do.
     */
    public static function dispatch(string $reason): self
    {
        return new self('profile.dispatch', $reason);
    }

    /**
     * Refuses a profile that is not offered: hidden, deleted or never there.
     */
    public static function unavailable(): self
    {
        return new self('profile.unavailable', __('profiles.refused.unavailable'), 'profile');
    }

    /**
     * Refuses native subagents on a profile that does not allow journal subagents.
     */
    public static function journalRequired(): self
    {
        return new self('profile.journal_required', __('profiles.refused.journal_required'), 'canDispatchNativeSubagents');
    }
}

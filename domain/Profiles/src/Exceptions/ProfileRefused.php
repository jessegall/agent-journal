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
     * The refusal for changing a profile the journal uses itself, which nobody is shown.
     */
    public static function hidden(): self
    {
        return new self('profile.hidden', __('profiles.refused.hidden'), 'name');
    }

    /**
     * The refusal for changing or deleting a profile the journal ships.
     */
    public static function shipped(string $name): self
    {
        return new self('profile.shipped', __('profiles.refused.shipped', ['name' => $name]), 'name');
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
}

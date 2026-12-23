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
     * Refuses anyone but a user to change which addresses a profile may reach, with where the user does it.
     *
     * @param  string  $name
     * @param  list<string>  $addresses  those that were requested
     * @return self
     */
    public static function addressesOfUser(string $name, array $addresses): self
    {
        $requested = implode(', ', $addresses);

        return new self(
            'profile.addresses_of_user',
            __('profiles.refused.addresses_of_user', [
                'name' => $name,
                'addresses' => $requested,
            ]),
            'access.addresses',
        );
    }

    /**
     * Refuses anyone but a user to put a working agent on a profile that may reach addresses.
     */
    public static function movedByAgent(string $name): self
    {
        return new self('profile.moved_by_agent', __('profiles.refused.moved_by_agent', ['name' => $name]));
    }

    /**
     * Refuses to move an agent off a profile the journal uses itself.
     */
    public static function agentOfHidden(): self
    {
        return new self('profile.agent_of_hidden', __('profiles.refused.agent_of_hidden'));
    }
}

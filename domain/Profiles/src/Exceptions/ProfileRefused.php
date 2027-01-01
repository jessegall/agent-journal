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
     * Refuses to put an agent on a profile the journal uses itself by hand.
     */
    public static function addedToHidden(): self
    {
        return new self('profile.added_to_hidden', __('profiles.refused.added_to_hidden'));
    }

    /**
     * Refuses anyone but a user to close an address of a profile, with where the user does it.
     *
     * @param  string  $name
     * @param  list<string>  $addresses  those that would close
     * @return self
     */
    public static function addressesOfUser(string $name, array $addresses): self
    {
        $closed = implode(', ', $addresses);

        return new self(
            'profile.addresses_of_user',
            __('profiles.refused.addresses_of_user', [
                'name' => $name,
                'addresses' => $closed,
            ]),
            'access.addresses',
        );
    }

    /**
     * Refuses anyone but a user to let the agents of a profile open addresses.
     */
    public static function addressPermissionOfUser(string $name): self
    {
        return new self(
            'profile.address_permission_of_user',
            __('profiles.refused.address_permission_of_user', ['name' => $name]),
            'access.canOpenAddresses',
        );
    }

    /**
     * Refuses to change what the agents of the profile may use of other parts of the journal, which a user does.
     */
    public static function grantsOfUser(string $name): self
    {
        return new self(
            'profile.grants_of_user',
            __('profiles.refused.grants_of_user', ['name' => $name]),
            'access.grants',
        );
    }

    /**
     * Refuses a request for addresses without the reason a user decides by.
     *
     * @param  list<string>  $addresses  those that were requested
     * @return self
     */
    public static function addressesWithoutReason(array $addresses): self
    {
        $requested = implode(', ', $addresses);

        return new self(
            'profile.addresses_without_reason',
            __('profiles.refused.addresses_without_reason', ['addresses' => $requested]),
            'reason',
        );
    }

    /**
     * Refuses anyone but a user to put a working agent on a profile that may reach or open addresses.
     */
    public static function movedByAgent(string $name): self
    {
        return new self(
            'profile.moved_by_agent',
            __('profiles.refused.moved_by_agent', ['name' => $name]),
            nextStep: __('profiles.prompts.refused.moved_by_agent'),
        );
    }

    /**
     * Refuses to move an agent off the profile it works by, with what to do instead.
     */
    public static function chosenOnce(string $name): self
    {
        return new self('profile.chosen_once', __('profiles.refused.chosen_once', ['name' => $name]));
    }

    /**
     * Refuses to move an agent off a profile the journal uses itself.
     */
    public static function agentOfHidden(): self
    {
        return new self('profile.agent_of_hidden', __('profiles.refused.agent_of_hidden'));
    }

    /**
     * Refuses an agent that changes which image its own profile starts on.
     */
    public static function ownImage(string $name): self
    {
        return new self('profile.own_image', __('profiles.refused.own_image', ['name' => $name]));
    }
}

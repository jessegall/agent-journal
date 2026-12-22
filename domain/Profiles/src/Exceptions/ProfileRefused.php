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
     * Refuses toolkits for a profile that is hidden or gone.
     */
    public static function toolkitsUnavailable(): self
    {
        return new self('profile.toolkits_unavailable', __('profiles.refused.toolkits_unavailable'));
    }

    /**
     * Refuses a Save of toolkits made on an older version of the profile's choice.
     */
    public static function toolkitsStale(): self
    {
        return new self('profile.toolkits_stale', __('profiles.refused.toolkits_stale'));
    }

    /**
     * Refuses a Save of toolkits whose review no longer matches the catalogue.
     */
    public static function toolkitPreviewChanged(): self
    {
        return new self('profile.toolkit_preview_changed', __('profiles.refused.toolkit_preview_changed'));
    }

    /**
     * Refuses to discard a draft of toolkits the profile does not have.
     */
    public static function noToolkitDraft(): self
    {
        return new self('profile.no_toolkit_draft', __('profiles.refused.no_toolkit_draft'));
    }

    /**
     * Refuses to restore a choice of toolkits the profile never saved.
     */
    public static function noToolkitChoice(int $number): self
    {
        return new self('profile.no_toolkit_choice', __('profiles.refused.no_toolkit_choice', ['number' => $number]));
    }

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

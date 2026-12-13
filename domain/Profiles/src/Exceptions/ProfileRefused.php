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
     * The refusal for a program no account provider brings.
     */
    public static function programUnknown(string $program): self
    {
        return new self('profile.program_unknown', __('profiles.refused.program_unknown', ['program' => $program]), 'program');
    }

    /**
     * The refusal for changing a profile the journal uses itself, which nobody is shown.
     */
    public static function hidden(): self
    {
        return new self('profile.hidden', __('profiles.refused.hidden'), 'name');
    }
}

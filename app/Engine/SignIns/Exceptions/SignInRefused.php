<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * Thrown when a service lets nobody in with what was filled in. It names the field to change.
 */
final class SignInRefused extends DomainRefusal
{
    /**
     * What was filled in at the field is wrong, for the reason.
     */
    public static function at(string $field, string $reason): self
    {
        return new self('sign_in.refused', $reason, $field);
    }

    /**
     * The field has to be filled in too.
     */
    public static function needs(string $field): self
    {
        return new self('sign_in.needed', __('core.sign_in.needed'), $field);
    }

    /**
     * What was filled in at the field cannot be what it is for.
     */
    public static function notValid(string $field): self
    {
        return new self('sign_in.not_valid', __('core.sign_in.not_valid'), $field);
    }

    /**
     * The saved key that was chosen for the field is gone.
     */
    public static function keyGone(string $field): self
    {
        return new self('sign_in.key_gone', __('core.sign_in.key_gone'), $field);
    }
}

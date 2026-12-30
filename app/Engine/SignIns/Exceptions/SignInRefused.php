<?php

declare(strict_types=1);

namespace App\Engine\SignIns\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Throwable;

/**
 * Thrown when a service lets nobody in with what was filled in. It names the field to change.
 */
final class SignInRefused extends DomainRefusal
{
    /**
     * What was filled in at the field is wrong, for the reason.
     *
     * @param  string  $field
     * @param  string  $reason
     * @param  Option<Throwable>  $cause
     * @return self
     */
    public static function at(string $field, string $reason, Option $cause = new None()): self
    {
        return new self('sign_in.refused', $reason, $field, $cause);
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

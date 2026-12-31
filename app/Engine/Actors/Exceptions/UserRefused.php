<?php

declare(strict_types=1);

namespace App\Engine\Actors\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A change to the users that is refused, in words for the user who requested it.
 */
final class UserRefused extends DomainRefusal
{
    /**
     * Refuses a change by a user who is no owner.
     */
    public static function notAnOwner(): self
    {
        return new self('user.not_an_owner', __('core.engine.actors.refused.not_an_owner'));
    }

    /**
     * Refuses an email address that another user signs in with.
     */
    public static function emailTaken(): self
    {
        return new self('user.email_taken', __('core.engine.actors.refused.email_taken'), 'email');
    }

    /**
     * Refuses an owner who deletes themselves.
     */
    public static function isYourself(): self
    {
        return new self('user.is_yourself', __('core.engine.actors.refused.is_yourself'));
    }

    /**
     * Refuses a change after which nobody manages the users.
     */
    public static function lastOwner(): self
    {
        return new self('user.last_owner', __('core.engine.actors.refused.last_owner'));
    }

    /**
     * Refuses to make an owner of a user who has not joined yet.
     */
    public static function notJoined(): self
    {
        return new self('user.not_joined', __('core.engine.actors.refused.not_joined'));
    }

    /**
     * Refuses a password for a user who chose one before.
     */
    public static function hasJoined(): self
    {
        return new self('user.has_joined', __('core.engine.actors.refused.has_joined'));
    }
}

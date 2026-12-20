<?php

declare(strict_types=1);

namespace Domain\Integrations\Exceptions;

use RuntimeException;

/**
 * An action of a service the journal cannot do, with the reason as the reviewer reads it.
 */
final class ActionUnavailable extends RuntimeException
{
    /**
     * A path the journal cannot fill in safely.
     */
    public static function path(): self
    {
        return new self(__('integrations.unavailable_action.path'));
    }

    /**
     * An action that runs at another address than the service.
     */
    public static function elsewhere(): self
    {
        return new self(__('integrations.unavailable_action.elsewhere'));
    }

    /**
     * A way to sign in the journal cannot do.
     */
    public static function signIn(): self
    {
        return new self(__('integrations.unavailable_action.sign_in'));
    }

    /**
     * A required value the journal cannot send.
     */
    public static function parameter(): self
    {
        return new self(__('integrations.unavailable_action.parameter'));
    }

    /**
     * A body that is neither JSON nor a form, such as a file.
     */
    public static function body(): self
    {
        return new self(__('integrations.unavailable_action.body'));
    }

    /**
     * An action with more arguments than an agent is given.
     */
    public static function tooLarge(): self
    {
        return new self(__('integrations.unavailable_action.too_large'));
    }
}

<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * A driver that did not take up the earlier conversation, before it got a prompt.
 */
final class SessionNotResumed extends DomainRefusal
{
    /**
     * The driver ended or opened another conversation.
     */
    public static function byDriver(): self
    {
        return new self('driver_start.session_not_resumed', __('core.engine.drivers.session_not_resumed.by_driver'));
    }
}

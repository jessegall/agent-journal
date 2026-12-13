<?php

declare(strict_types=1);

namespace App\Engine\SystemBridge\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;

/**
 * The journal could not read the user's machine: the system bridge is off or its folder is not there.
 */
final class SystemBridgeUnreachable extends DomainRefusal
{
    /**
     * Fails for a bridge that is off or whose folder cannot be read.
     */
    public static function create(): self
    {
        return new self('system_bridge.unreachable', __('core.engine.system_bridge.unreachable.create'), 'folder');
    }
}

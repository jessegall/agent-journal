<?php

declare(strict_types=1);

namespace App\Engine\Drivers\CleanUp\Reasons;

use App\Engine\Drivers\CleanUp\Contracts\CleanUpReason;
use Override;

/**
 * Nobody looked lately at what the copy holds, such as while the machine it is on is off.
 */
final readonly class CopyUnread implements CleanUpReason
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function text(): string
    {
        return __('core.engine.drivers.clean_up.copy_unread');
    }
}

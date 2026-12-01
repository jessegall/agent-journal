<?php

declare(strict_types=1);

namespace App\Drivers\Hooks;

use App\Drivers\Contracts\DriverCall;
use Closure;

/**
 * A native notification that a request failed: it answers with the empty reply of a hook that only reports, and never
 * walks the stack, so it cannot change a permission decision.
 */
final readonly class NotificationCall implements DriverCall
{
    public function replyWith(Closure $answerByJournal): DriverReply
    {
        return DriverReply::emptyObject();
    }
}

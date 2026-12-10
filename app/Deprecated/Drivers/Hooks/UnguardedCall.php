<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Hooks;

use App\Deprecated\Drivers\Contracts\DriverCall;
use Closure;
use App\Deprecated\Drivers\Hooks\DriverReply;

/**
 * A native call for a tool that only reads, such as reading a file: no state of the journal guards it, so the
 * driver gets the neutral reply and its own permission handling decides.
 *
 * @deprecated
 */
final readonly class UnguardedCall implements DriverCall
{
    public function __construct(private DriverReply $reply) {}

    public function walksStack(): bool
    {
        return false;
    }

    public function replyWith(Closure $byJournal): DriverReply
    {
        return $this->reply;
    }
}

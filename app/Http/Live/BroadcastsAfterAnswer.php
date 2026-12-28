<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Queue\Attributes\Connection;
use Illuminate\Support\Facades\App;

/**
 * Has a broadcast raised in a request go out once the answer is sent, on Laravel's deferred connection. A worker that
 * never ends has no answer to wait for, so there it goes at once.
 */
#[Connection('deferred')]
trait BroadcastsAfterAnswer
{
    /**
     * Whether the broadcast goes at once.
     */
    public function shouldBroadcastNow(): bool
    {
        return App::runningInConsole();
    }
}

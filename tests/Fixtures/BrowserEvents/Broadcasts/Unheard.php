<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;

final class Unheard implements ShouldBroadcastNow
{
    /** The name it is sent as. */
    public function broadcastAs(): string
    {
        return 'Unheard';
    }

    /** @return list<string> */
    public function broadcastOn(): array
    {
        return [];
    }
}

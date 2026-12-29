<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

final class NoDot implements ShouldBroadcast
{
    /**
     * The name it is sent as.
     */
    public function broadcastAs(): string
    {
        return 'NoDot';
    }

    /**
     * No channel is needed here.
     *
     * @return list<string>
     */
    public function broadcastOn(): array
    {
        return [];
    }
}

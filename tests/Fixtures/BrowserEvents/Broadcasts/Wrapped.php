<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

final class Wrapped implements ShouldBroadcast
{
    /**
     * The name it is sent as.
     */
    public function broadcastAs(): string
    {
        return 'Wrapped';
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

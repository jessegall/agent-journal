<?php

declare(strict_types=1);

namespace Tests\Fixtures\BrowserEvents\Broadcasts;

use Illuminate\Contracts\Broadcasting\ShouldBroadcast;

final class Made implements ShouldBroadcast
{
    public function __construct(private string $group) {}

    /** The name it is sent as. */
    public function broadcastAs(): string
    {
        return $this->group;
    }

    /** @return list<string> */
    public function broadcastOn(): array
    {
        return [];
    }
}

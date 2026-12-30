<?php

declare(strict_types=1);

namespace App\Http\Live;

use Illuminate\Broadcasting\PrivateChannel;
use Override;

/**
 * Sends a broadcast on the channel of each of its viewers.
 *
 * @property-read list<string> $viewerIds
 */
trait SentToViewers
{
    /**
     * {@inheritDoc}
     *
     * @return list<PrivateChannel>
     */
    #[Override]
    final public function broadcastOn(): array
    {
        return array_map(ViewerChannel::of(...), $this->viewerIds);
    }
}

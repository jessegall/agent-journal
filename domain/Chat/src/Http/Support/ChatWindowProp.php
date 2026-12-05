<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Support;

use App\Http\Attributes\Live;
use App\Http\Contracts\LivePageProps;
use Closure;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Pages\Chat\Resolvers\ChatWindowResolver;
use Inertia\LiveProp;

/**
 * The chat window a chat page shows, read again whenever the agents' activity changes, so a new message or a lost
 * connection reads it again.
 */
final readonly class ChatWindowProp
{
    public function __construct(private ChatWindowResolver $window) {}

    public function live(LivePageProps $live): LiveProp|Closure
    {
        return $live->value($this->read(...), new Live(Live::AGENT_ACTIVITY));
    }

    private function read(): ChatWindowData
    {
        return $this->window->resolve();
    }
}

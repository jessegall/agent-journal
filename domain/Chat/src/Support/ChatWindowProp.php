<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\Attributes\Live;
use App\Http\Contracts\LivePageProps;
use Closure;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Requests\ConversationRequest;
use Inertia\LiveProp;

/**
 * The chat window a chat page shows, read again whenever the agents' activity changes, so a new message or a lost
 * connection reads it again.
 */
final readonly class ChatWindowProp
{
    public function __construct(private ChatReader $reader, private ConversationRequest $request) {}

    public function live(LivePageProps $live): LiveProp|Closure
    {
        return $live->value($this->read(...), new Live(Live::AGENT_ACTIVITY));
    }

    private function read(): ChatWindowData
    {
        return $this->reader->fill($this->request, ChatWindowData::build())->finish();
    }
}

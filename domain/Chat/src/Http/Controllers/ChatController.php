<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Web\Attributes\Live;
use App\Web\LiveProps;
use Domain\Chat\Data\ChatWindowData;
use Domain\Chat\Http\Requests\ConversationRequest;
use Domain\Chat\Support\ChatReader;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * A chat on its own page: the inbox its address names, or the chat with an agent the viewer has no inbox with yet. Its
 * chat prop is live on the agents' activity, so a new message or a lost connection reads it again.
 */
final readonly class ChatController
{
    public const string PAGE = 'chat/Chat';

    public function __construct(private ResponseFactory $inertia, private LiveProps $live, private ChatReader $reader) {}

    public function conversation(ConversationRequest $request): Response
    {
        return $this->chatOf($request);
    }

    public function agent(ConversationRequest $request): Response
    {
        return $this->chatOf($request);
    }

    private function chatOf(ConversationRequest $request): Response
    {
        $read = fn () => $this->reader->fill($request, ChatWindowData::build())->finish();

        return $this->inertia->render(self::PAGE, ['chat' => $this->live->value($read, new Live(Live::AGENT_ACTIVITY))]);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Web\Creation\Contracts\PageBuilder;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Http\Pages\Chats\ChatsShow;
use Domain\Chat\Support\ChatReader;
use Illuminate\Http\Request;

final readonly class ChatPageBuilder implements PageBuilder
{
    public function __construct(private ChatReader $chat, private ChatsShow $layout) {}

    public function build(Request $visit): ChatPageData
    {
        $chat = $this->chat->fill($visit, ChatData::build())->finish();

        return ChatPageData::build()->shown($this->layout->of($chat))->finish();
    }
}

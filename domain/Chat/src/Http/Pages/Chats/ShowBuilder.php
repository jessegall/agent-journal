<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats;

use App\Web\Creation\SurfaceContext;
use Domain\Chat\Http\Pages\Chats\Show as ChatPageData;

use App\Web\Creation\Contracts\ContextPageBuilder;
use Domain\Chat\Data\ChatData;
use Domain\Chat\Http\Pages\Chats\ChatsShow;
use Domain\Chat\Support\ChatReader;

final readonly class ShowBuilder implements ContextPageBuilder
{
    public function __construct(private ChatReader $chat, private ChatsShow $layout) {}

    public function build(SurfaceContext $context): ChatPageData
    {
        $visit = $context->visit();

        $chat = $this->chat->fill($visit, ChatData::build())->finish();

        return ChatPageData::build()->shown($this->layout->of($chat))->finish();
    }
}

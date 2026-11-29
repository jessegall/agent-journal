<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats;

use App\Support\Layout\DeclaredLayoutData;
use App\Support\Layout\LayoutNativeData;
use App\Support\Layout\NativePage;
use Domain\Chat\Data\ChatData;

/**
 * The chat on its own page, drawn whole by the chat part the Home chat window also draws.
 */
final readonly class ChatsShow extends ChatsPage
{
    public function of(ChatData $chat): DeclaredLayoutData
    {
        return NativePage::of('chat', LayoutNativeData::build()->component('chat/ChatPart')->props($chat)->finish());
    }
}

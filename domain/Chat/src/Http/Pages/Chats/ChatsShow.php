<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages\Chats;

use App\Http\Pages\Page;

use App\Support\Layout\DeclaredLayoutData;
use App\Http\Components\Native\LayoutNativeData;
use App\Http\Components\Native\NativePage;
use Domain\Chat\Data\ChatData;

/**
 * The chat on its own page, drawn whole by the chat part the Home chat window also draws.
 */
final readonly class ChatsShow extends Page
{
    public function of(ChatData $chat): DeclaredLayoutData
    {
        return NativePage::of('chat', LayoutNativeData::build()->component('chat/ChatPart')->props($chat)->finish());
    }
}

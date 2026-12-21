<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Support;

use Domain\Chat\Commands\CreateChatPin\CreateChatPinCommand;
use Domain\Chat\Data\CreateChatPinData;
use Domain\Chat\Models\ChatPin;
use Domain\Chat\Resources\ChatPinResource;

trait SeedsChatPins
{
    /**
     * Pins it at the top of the chat, as the signed-in actor.
     */
    private function pin(string $inboxId, string $destination, string $text = 'The new page is ready'): ChatPinResource
    {
        return $this->dispatch(new CreateChatPinCommand($inboxId, CreateChatPinData::new($text, $destination)));
    }

    /**
     * The words of the pins of the chat, the first first.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function pinnedTextsIn(string $inboxId): array
    {
        return ChatPin::query()->inInbox($inboxId)->lastPinnedFirst()->pluck('text')->all();
    }
}

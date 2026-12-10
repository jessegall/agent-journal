<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use Domain\Chat\Http\Layouts\ChatsPageLayout;
use Illuminate\Http\Request;

/**
 * One chat beside the list: its messages and marks in the order they happened. Opening it changes nothing.
 */
final class ChatShowPage extends ChatsPageLayout
{
    /**
     * The texts of the box a message is written in.
     */
    private const array COMPOSER = [
        'placeholder' => 'Write a message',
        'send' => 'Send',
    ];

    protected function selectedKey(Request $request): string|null
    {
        return $this->inboxId($request);
    }

    protected function props(Request $request): array
    {
        $entries = $this->chats->entriesOf($this->inboxId($request));

        return [
            'entries' => $entries,
            'composer' => self::COMPOSER,
        ];
    }

    /**
     * The id of the inbox the route names.
     */
    private function inboxId(Request $request): string
    {
        return (string) $request->route('inbox');
    }
}

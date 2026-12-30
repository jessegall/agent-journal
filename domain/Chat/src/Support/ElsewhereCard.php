<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Chat\Data\NewChatElsewhereData;
use Illuminate\Container\Attributes\Config;

/**
 * The words of a new chat that works outside your own terminal: a journal on a server names that server.
 */
final readonly class ElsewhereCard
{
    public function __construct(
        #[Config('journal.on_server')]
        private bool $isOnServer,
    ) {}

    /**
     * The card in the words that fit where the journal stands.
     */
    public function card(): NewChatElsewhereData
    {
        if ($this->isOnServer) {
            return NewChatElsewhereData::from([
                'label' => __('chat.new_chat.on_server_label'),
                'line' => __('chat.new_chat.on_server_line'),
            ]);
        }

        return NewChatElsewhereData::from([
            'label' => __('chat.new_chat.elsewhere_label'),
            'line' => __('chat.new_chat.elsewhere_line'),
        ]);
    }
}

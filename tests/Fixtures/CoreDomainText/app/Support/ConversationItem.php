<?php

declare(strict_types=1);

namespace Tests\Fixtures\CoreDomainText\Support;

/** Counts conversational records. */
final class ConversationItem
{
    public function currentConversations(): string
    {
        return 'Open a conversation';
    }

    public const string PRODUCT = 'ChatGPT';
}

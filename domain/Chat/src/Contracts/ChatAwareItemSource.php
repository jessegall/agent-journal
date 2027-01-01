<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

/**
 * A source of items whose order or words depend on the chat that lists them.
 */
interface ChatAwareItemSource extends PanelItemSource
{
    /**
     * The source as it gives the items in the chat of the inbox.
     */
    public function inChat(string $inboxId): PanelItemSource;

    /**
     * The broadcasts after which the items of the chat may stand or read otherwise, beside those of the records
     * themselves.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    public function changeEventsIn(string $inboxId): array;
}

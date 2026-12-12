<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Http\ChildPages\ChildPageRegistry;
use Domain\Chat\Data\ChatPanelData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;

/**
 * The panels that open beside a chat: every child page a domain registered for one.
 */
final readonly class ChatPanelReader
{
    public function __construct(private ChildPageRegistry $childPages) {}

    /**
     * The panels of the chat, in their order.
     *
     * @return list<ChatPanelData>
     */
    public function panelsOf(string $inboxId): array
    {
        $panels = [];

        foreach ($this->childPages->childrenOf(ChatPanelPageLayout::class) as $page) {
            $panels[] = ChatPanelData::ofPage($page, $inboxId);
        }

        return $panels;
    }
}

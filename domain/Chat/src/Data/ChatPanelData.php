<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One panel that opens beside a chat: its tab, the address that opens it, the component that draws it and what it
 * shows while it is empty.
 */
#[TypeScript]
final class ChatPanelData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $href,
        public readonly PageComponentData $component,
        public readonly PageNoticeData $emptyNotice,
    ) {}

    /**
     * A panel page's tab, its address for the chat, its component and its empty notice.
     *
     * @param  class-string<ChatPanelPageLayout>  $page
     * @return self
     */
    public static function ofPage(string $page, string $inboxId): self
    {
        $href = route($page::route(), ['inbox' => $inboxId]);

        return new self($page::key(), $page::label(), $href, $page::panelComponent(), $page::emptyNotice());
    }
}

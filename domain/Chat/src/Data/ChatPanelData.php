<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageNoticeData;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Attributes\EndedNotice;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panel open beside a chat, or a card over it: its key, under which the viewer's choices for it are kept, what it shows while it is
 * empty, and what it shows above its records while every one has ended.
 */
#[TypeScript]
final class ChatPanelData extends JournalData
{
    /**
     * @param  string  $key
     * @param  PageNoticeData  $emptyNotice
     * @param  Option<PageNoticeData>  $endedNotice
     */
    public function __construct(
        public readonly string $key,
        public readonly PageNoticeData $emptyNotice,
        public readonly Option $endedNotice,
    ) {}

    /**
     * The panel a page draws, or a floating card.
     *
     * @param  class-string<ChatPanelPageLayout|ChatCard>  $page
     * @return self
     */
    public static function ofPage(string $page): self
    {
        return new self(ChildScreen::of($page)->key, EmptyNotice::of($page), EndedNotice::find($page));
    }
}

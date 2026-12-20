<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageNoticeData;
use App\Http\Screens\Attributes\ChildScreen;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Http\Layouts\ChatPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The panel open beside a chat: its key, under which the viewer's choices for it are kept, and what it shows while it is
 * empty.
 */
#[TypeScript]
final class ChatPanelData extends JournalData
{
    public function __construct(public readonly string $key, public readonly PageNoticeData $emptyNotice) {}

    /**
     * The panel a page draws.
     *
     * @param  class-string<ChatPanelPageLayout>  $page
     * @return self
     */
    public static function ofPage(string $page): self
    {
        return new self(ChildScreen::of($page)->key, EmptyNotice::of($page));
    }
}

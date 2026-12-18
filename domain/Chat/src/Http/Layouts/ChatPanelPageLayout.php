<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use Domain\Chat\Http\Pages\ChatShowPage;
use Override;

/**
 * A chat with one panel open beside it. Any domain adds a panel by registering its page, which extends this one, in its
 * domain class's child pages; the page sends what the panel shows as its own items.
 */
#[ParentPage(ChatShowPage::class)]
abstract class ChatPanelPageLayout extends ChatPageLayout implements ChildScreen
{
    /**
     * What the panel shows while it holds nothing yet; its icon is the panel tab's too.
     */
    abstract public static function emptyNotice(): PageNoticeData;

    /**
     * The component that draws the panel's items.
     */
    abstract public static function panelComponent(): PageComponentData;

    /**
     * Whether the chat's toolbar offers the panel; one that does not opens from the chat's menu alone.
     */
    public static function isOnToolbar(): bool
    {
        return true;
    }

    /**
     * The page itself is the open panel.
     *
     * @return Option<class-string<self>>
     */
    #[Override]
    final protected function openPanelPage(): Option
    {
        return Some::create(static::class);
    }
}

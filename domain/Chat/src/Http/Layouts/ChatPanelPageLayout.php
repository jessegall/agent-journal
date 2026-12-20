<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\ParentPage;
use Domain\Chat\Http\Pages\ChatShowPage;
use Override;

/**
 * A chat with one panel open beside it. Any domain adds a panel by registering its page, which extends this one, in its
 * domain class's child pages; the page sends what the panel shows as its own items.
 */
#[ParentPage(ChatShowPage::class)]
abstract class ChatPanelPageLayout extends ChatPageLayout
{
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

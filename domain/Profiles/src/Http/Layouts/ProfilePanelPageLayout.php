<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Layouts;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\PageComponentData;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Override;

/**
 * A profile with one panel open beside it. Any domain adds a panel by listing its page, which extends this one, among
 * its child screens.
 */
#[ParentPage(ProfileShowPage::class)]
abstract class ProfilePanelPageLayout extends ProfileShowPageLayout implements ChildScreen
{
    /**
     * The component that draws the panel.
     */
    abstract public static function panelComponent(): PageComponentData;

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

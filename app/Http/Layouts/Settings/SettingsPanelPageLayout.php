<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Http\Data\PageComponentData;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The settings with one panel open beside them. Any domain adds a panel by listing its page, which extends this one, among
 * its child screens.
 */
#[ParentPage(SettingsPage::class)]
abstract class SettingsPanelPageLayout extends SettingsPageLayout implements ChildScreen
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

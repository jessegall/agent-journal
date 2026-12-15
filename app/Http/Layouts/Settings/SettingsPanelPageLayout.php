<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Data\PageComponentData;
use App\Http\Pages\Settings\SettingsPage;
use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\Contracts\ChildScreen;
use Override;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The settings with one panel open beside them, on the section of the page the panels open beside. Any domain adds a
 * panel by listing its page, which extends this one, among its child screens.
 */
#[ParentPage(SettingsPage::class)]
abstract class SettingsPanelPageLayout extends SettingGroupPageLayout implements ChildScreen
{
    /**
     * The component that draws the panel.
     */
    abstract public static function panelComponent(): PageComponentData;

    /**
     * The section of the page the panel opens beside.
     */
    #[Override]
    final public static function section(): SettingGroup
    {
        return SettingsPage::section();
    }

    /**
     * The address of the page the panel opens beside, whose link the sidebar marks.
     */
    #[Override]
    final protected function openHref(): string
    {
        $routeName = $this->pageRoutes->routeOf(SettingsPage::class)->name;

        return route($routeName);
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

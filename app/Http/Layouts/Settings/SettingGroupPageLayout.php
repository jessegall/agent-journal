<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Pages\Settings\SettingGroupData;
use App\Http\Screens\PageRouteReader;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * The page object of one of the journal's own sections of the settings: the settings of one group, at the page's own
 * address.
 */
abstract class SettingGroupPageLayout extends SettingsPageLayout
{
    #[Hidden, FromContainer(PageRouteReader::class)]
    public PageRouteReader $pageRoutes;

    /**
     * The group as an open section with its settings, in the order they are declared.
     */
    final protected function sectionOf(SettingGroup $group): SettingGroupData
    {
        return SettingGroupData::from([
            'key' => $group->value,
            'title' => $group->label(),
            'line' => $group->line(),
            'settings' => $this->settings->ofGroup($group),
            'settingsLabel' => null,
        ]);
    }

    /**
     * The address of the page itself.
     */
    #[Override]
    protected function openHref(): string
    {
        $routeName = $this->pageRoutes->routeOf(static::class)->name;

        return route($routeName);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Layouts\Settings;

use App\Engine\Settings\Data\SettingData;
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
     * The section of the settings the page shows.
     */
    abstract public static function section(): SettingGroup;

    /**
     * The section's group with its settings, in the order they are declared.
     */
    #[Override]
    protected function openSection(): SettingGroupData
    {
        $section = static::section();
        $settings = array_values(array_filter($this->settings->all(), $this->isInSection(...)));

        return SettingGroupData::from([
            'key' => $section->value,
            'title' => $section->label(),
            'line' => $section->line(),
            'settings' => $settings,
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

    /**
     * Whether the setting shows in the open section.
     */
    private function isInSection(SettingData $setting): bool
    {
        return $setting->group->is(static::section());
    }
}

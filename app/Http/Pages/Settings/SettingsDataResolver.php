<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Engine\Settings\Settings;
use App\Http\Pages\Contracts\PageResolver;
use Override;

/**
 * Every setting with its value, grouped by what it changes.
 *
 * @implements PageResolver<list<SettingGroupData>>
 */
final readonly class SettingsDataResolver implements PageResolver
{
    public function __construct(private Settings $settings) {}

    /**
     * The groups of settings by what they change, in the order of the groups; a group no setting declares is left out.
     *
     * @return list<SettingGroupData>
     */
    #[Override]
    public function resolve(): array
    {
        $settings = $this->settings->all();
        $groups = [];

        foreach (SettingGroup::cases() as $group) {
            $groups[] = self::groupDataOf($group, $settings);
        }

        $filled = array_filter($groups, self::hasSettings(...));

        return array_values($filled);
    }

    /**
     * One group as the page sends it, with the settings that declare it.
     *
     * @param  SettingGroup  $group
     * @param  list<SettingData>  $settings
     * @return SettingGroupData
     */
    private static function groupDataOf(SettingGroup $group, array $settings): SettingGroupData
    {
        $inGroup = [];

        foreach ($settings as $setting) {
            if ($setting->group->is($group)) {
                $inGroup[] = $setting;
            }
        }

        return SettingGroupData::from([
            'key' => $group->value,
            'title' => $group->label(),
            'line' => $group->line(),
            'settings' => $inGroup,
        ]);
    }

    /**
     * Whether the group holds any setting.
     */
    private static function hasSettings(SettingGroupData $group): bool
    {
        return $group->settings !== [];
    }
}

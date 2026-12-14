<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Settings;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Support\Str;
use Override;

/**
 * Every setting with its value, grouped by the part of the journal its key names before its first dot.
 *
 * @implements PageResolver<list<SettingGroupData>>
 */
final readonly class SettingsDataResolver implements PageResolver
{
    public function __construct(private Settings $settings) {}

    /**
     * The groups of settings, in the order their first setting is declared.
     *
     * @return list<SettingGroupData>
     */
    #[Override]
    public function resolve(): array
    {
        $grouped = collect($this->settings->all())->groupBy(self::groupOf(...));

        return $grouped->map(self::groupDataOf(...))->values()->all();
    }

    /**
     * The group a setting belongs to: its key up to the first dot.
     */
    private static function groupOf(SettingData $setting): string
    {
        return Str::before($setting->key, '.');
    }

    /**
     * One group as the page sends it, named for its part of the journal.
     *
     * @param  iterable<SettingData>  $settings
     * @param  string  $group
     * @return SettingGroupData
     */
    private static function groupDataOf(iterable $settings, string $group): SettingGroupData
    {
        $title = ucfirst($group);
        $listed = collect($settings)->values()->all();

        return SettingGroupData::from(['title' => $title, 'settings' => $listed]);
    }
}

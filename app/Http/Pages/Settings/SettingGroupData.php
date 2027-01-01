<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Data\SettingData;
use App\Engine\Settings\Enums\SettingGroup;
use App\Http\Data\PageLinkData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One section of the settings page: the settings of one subject, under its name and a line on what they change, with
 * the small label above its settings where the section shows more than its settings. A page below a section names
 * that section as the way back.
 */
#[TypeScript]
final class SettingGroupData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $title
     * @param  Option<string>  $line
     * @param  list<SettingData>  $settings
     * @param  Option<string>  $settingsLabel
     * @param  list<SettingGroupData>  $groups  the groups below its own settings, each under its title and line
     * @param  Option<PageLinkData>  $back
     * @param  bool  $isHeadless  whether what the section shows carries its own title
     */
    public function __construct(
        public readonly string $key,
        public readonly string $title,
        public readonly Option $line,
        #[DataCollectionOf(SettingData::class)]
        public readonly array $settings,
        public readonly Option $settingsLabel,
        #[DataCollectionOf(self::class)]
        public readonly array $groups,
        public readonly Option $back,
        public readonly bool $isHeadless = false,
    ) {}

    /**
     * The settings of one group, under the group's own title and line.
     *
     * @param  SettingGroup  $group
     * @param  list<SettingData>  $settings
     * @return self
     */
    public static function ofGroup(SettingGroup $group, array $settings): self
    {
        return self::from([
            'key' => $group->value,
            'title' => $group->label(),
            'line' => $group->line(),
            'settings' => $settings,
        ]);
    }

    /**
     * The same section with a label above its settings, for one that shows more than those; itself without settings.
     */
    public function withSettingsLabel(): self
    {
        if ($this->settings === []) {
            return $this;
        }

        return clone ($this, ['settingsLabel' => new Some(__('core.pages.settings.domain.settings_label'))]);
    }
}

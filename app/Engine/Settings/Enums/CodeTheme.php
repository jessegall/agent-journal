<?php

declare(strict_types=1);

namespace App\Engine\Settings\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use App\Engine\Settings\Contracts\Settings;
use App\Engine\Settings\Data\SettingChoiceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The colours all code in the journal has, chosen in the settings.
 */
#[TypeScript]
enum CodeTheme: string
{
    use ComparesSelf;
    case IslandsDark = 'islands-dark';
    case IslandsLight = 'islands-light';
    case Darcula = 'darcula';
    case Journal = 'journal';

    /**
     * The key of the setting that holds the chosen one.
     */
    public const string SETTING = 'engine.code_theme';

    /**
     * The one that is chosen now.
     */
    public static function chosen(Settings $settings): self
    {
        return self::from($settings->textOf(self::SETTING));
    }

    /**
     * Every theme as a choice of the setting.
     *
     * @return list<SettingChoiceData>
     */
    public static function choices(): array
    {
        return array_map(
            static fn (self $theme): SettingChoiceData => SettingChoiceData::of($theme->value, $theme->label()),
            self::cases(),
        );
    }

    /**
     * Its name in the list of themes.
     */
    public function label(): string
    {
        return match ($this) {
            self::IslandsDark => __('core.frontend.color_schemes.islands_dark'),
            self::IslandsLight => __('core.frontend.color_schemes.islands_light'),
            self::Darcula => __('core.frontend.color_schemes.darcula'),
            self::Journal => __('core.frontend.color_schemes.journal'),
        };
    }
}

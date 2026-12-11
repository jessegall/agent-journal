<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Data\SettingData;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every declared setting with its label, its value and its default.
 */
#[TypeScript]
final class SettingsPage extends PageObject
{
    public string $title = 'Settings';

    /**
     * @var list<SettingData>
     */
    #[DataResolver(SettingsDataResolver::class), DataCollectionOf(SettingData::class)]
    public ClosureLazy|array $settings;

    /**
     * The settings page under the app's pages.
     */
    public function component(): string
    {
        return 'settings/Index';
    }
}

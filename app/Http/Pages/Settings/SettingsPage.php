<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Engine\Settings\Resources\SettingResource;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every declared setting with its label, its value and its default.
 */
#[TypeScript]
final class SettingsPage extends PageObject
{
    public string $title = 'Settings';

    /**
     * @var list<SettingResource>
     */
    #[DataResolver(SettingsDataResolver::class), DataCollectionOf(SettingResource::class)]
    public array $settings;

    /**
     * The settings page under the app's pages.
     */
    public function component(): string
    {
        return 'settings/Index';
    }
}

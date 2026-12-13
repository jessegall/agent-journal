<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every declared setting with its label, its value and its default.
 */
#[TypeScript]
final class SettingsPage extends PageObject
{
    #[Computed]
    public string $title {
        get => __('core.pages.settings.title');
    }

    /**
     * @var list<SettingGroupData>
     */
    #[DataResolver(SettingsDataResolver::class), DataCollectionOf(SettingGroupData::class)]
    public ClosureLazy|array $groups;

    /**
     * The word on a setting's save button.
     */
    #[Computed]
    public string $saveLabel {
        get => __('core.pages.settings.save_label');
    }

    /**
     * The word on a changed setting's reset button.
     */
    #[Computed]
    public string $resetLabel {
        get => __('core.pages.settings.reset_label');
    }

    #[Computed]
    public string $setupsLabel {
        get => __('core.pages.settings.setups_label');
    }

    /**
     * Where the setups list is.
     */
    #[Computed]
    public string $setupsHref {
        get => route('settings.setups');
    }

    /**
     * The settings page under the app's pages.
     */
    #[Override]
    public function component(): string
    {
        return 'settings/Index';
    }
}

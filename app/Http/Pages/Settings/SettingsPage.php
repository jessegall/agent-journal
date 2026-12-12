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
    public string $title = 'Settings';

    /**
     * @var list<SettingGroupData>
     */
    #[DataResolver(SettingsDataResolver::class), DataCollectionOf(SettingGroupData::class)]
    public ClosureLazy|array $groups;

    /**
     * The word on a setting's save button.
     */
    public string $saveLabel = 'Save';

    /**
     * The word on a changed setting's reset button.
     */
    public string $resetLabel = 'Reset to default';

    public string $setupsLabel = 'Setups';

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

<?php

declare(strict_types=1);

namespace App\Http\Pages\Settings;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Data\VersionPanelData;
use App\Http\Layouts\Settings\SettingsPanelPageLayout;
use Override;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The settings with the Updates panel beside them: the version that runs, the newest one of its branch and Update now.
 */
#[TypeScript]
final class VersionPage extends SettingsPanelPageLayout
{
    /**
     * @var ClosureLazy|VersionPanelData
     */
    #[DataResolver(VersionPanelDataResolver::class)]
    public ClosureLazy|VersionPanelData $updates;

    #[Override]
    public static function key(): string
    {
        return 'updates';
    }

    #[Override]
    public static function label(): string
    {
        return __('core.pages.settings.updates.label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Restart;
    }

    #[Override]
    public static function route(): string
    {
        return 'settings.updates';
    }

    #[Override]
    public static function position(): int
    {
        return 20;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'pages/settings/partials/UpdatesPanel');
    }
}

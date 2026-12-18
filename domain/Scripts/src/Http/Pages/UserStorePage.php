<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageComponentData;
use App\Http\Layouts\Settings\DomainSettingsPanelPageLayout;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Http\Resolvers\UserStorePanelDataResolver;
use Domain\Scripts\ScriptsDomain;
use Inertia\LiveProp;
use Override;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Scripts section of the settings with the values scripts keep for the signed-in user beside it.
 */
#[TypeScript]
final class UserStorePage extends DomainSettingsPanelPageLayout
{
    /**
     * @var LiveProp|ScriptStorePanelData
     */
    #[DataResolver(UserStorePanelDataResolver::class, reloadSignals: [
        ScriptEvent::class,
        ScriptStoreValueEvent::class,
    ])]
    public LiveProp|ScriptStorePanelData $store;

    #[Override]
    public static function key(): string
    {
        return 'store';
    }

    #[Override]
    public static function label(): string
    {
        return __('scripts.pages.store.settings_label');
    }

    #[Override]
    public static function icon(): Icon
    {
        return Icon::Records;
    }

    #[Override]
    public static function route(): string
    {
        return 'settings.store';
    }

    #[Override]
    public static function position(): int
    {
        return 10;
    }

    #[Override]
    public static function panelComponent(): PageComponentData
    {
        return PageComponentData::ofPage(self::class, 'components/reader/ScriptStorePanel');
    }

    #[Override]
    public static function domain(): string
    {
        return ScriptsDomain::class;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Layouts\Settings\DomainSettingsPanelPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SettingsOf;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Http\Requests\SettingStoreRequest;
use Domain\Scripts\Http\Resolvers\UserStorePanelDataResolver;
use Domain\Scripts\ScriptsDomain;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Scripts section of the settings with the values scripts keep for the signed-in user beside it.
 */
#[TypeScript]
#[SettingsOf(ScriptsDomain::class)]
#[PanelComponent('components/reader/ScriptStorePanel')]
#[ChildScreen('store', 'settings.store', 'scripts.pages.store.settings_label', Icon::Records, 10)]
#[PageRequest(SettingStoreRequest::class)]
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
}

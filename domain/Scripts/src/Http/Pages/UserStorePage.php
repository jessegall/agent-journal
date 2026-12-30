<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Layouts\Settings\DomainSettingsPanelPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SettingsOf;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Http\Requests\SettingStoreRequest;
use Domain\Scripts\Http\Resolvers\UserStorePanelDataResolver;
use Domain\Scripts\ScriptsDomain;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Scripts section of the settings with the values scripts keep for the signed-in user beside it.
 */
#[TypeScript]
#[SettingsOf(ScriptsDomain::class)]
#[PageRequest(SettingStoreRequest::class)]
#[PanelComponent('components/reader/ScriptStorePanel')]
#[ChildScreen('store', 'settings.store', 'scripts.pages.store.settings_label', Icon::Records, 10)]
final class UserStorePage extends DomainSettingsPanelPageLayout
{
    #[Hidden, FromContainer(UserStorePanelDataResolver::class)]
    public UserStorePanelDataResolver $storePanel;

    /**
     * What scripts keep for this user, reloaded for their own values and listed scripts.
     */
    #[Computed]
    public LiveProp|ScriptStorePanelData $store {
        get => DataResolver::liveReadWithLateEvents(
            $this->storePanel->resolve(...),
            $this->storePanel->reloadEvents(...),
        );
    }

    /**
     * Clear store, which asks first.
     */
    #[Computed]
    public ClosureLazy|PageActionData $clearStore {
        get => DataResolver::lazyReadOf($this->storePanel->clearAction(...));
    }
}

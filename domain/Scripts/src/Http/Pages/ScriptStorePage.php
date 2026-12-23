<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptStoreRequest;
use Domain\Scripts\Http\Resolvers\ScriptStorePanelDataResolver;
use Inertia\LiveProp;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the values it keeps beside it.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptStorePanel')]
#[ChildScreen('store', 'scripts.store', 'scripts.pages.store.label', Icon::Records, 30)]
#[PageRequest(ScriptStoreRequest::class)]
final class ScriptStorePage extends ScriptPanelPageLayout
{
    /**
     * @var LiveProp|ScriptStorePanelData
     */
    #[DataResolver(ScriptStorePanelDataResolver::class, reloadSignals: [
        ScriptEvent::class,
        ScriptStoreValueEvent::class,
    ])]
    public LiveProp|ScriptStorePanelData $store;
}

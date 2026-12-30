<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Http\Layouts\ScriptPanelPageLayout;
use Domain\Scripts\Http\Requests\ScriptStoreRequest;
use Domain\Scripts\Http\Resolvers\ScriptStorePanelDataResolver;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Nodes\StoreNode;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A script with the values it keeps beside it.
 */
#[TypeScript]
#[PageRequest(ScriptStoreRequest::class)]
#[PanelComponent('components/reader/ScriptStorePanel')]
#[ChildScreen('store', 'scripts.store', 'scripts.pages.store.label', Icon::Records, 30)]
final class ScriptStorePage extends ScriptPanelPageLayout
{
    #[Hidden, FromContainer(ScriptStorePanelDataResolver::class)]
    public ScriptStorePanelDataResolver $storePanel;

    /**
     * The values the script keeps, and the shared ones it uses.
     */
    #[Computed]
    public LiveProp|ScriptStorePanelData $store {
        get => DataResolver::liveReadWithLateEvents($this->storePanel->resolve(...), $this->storeEvents(...));
    }

    /**
     * Clear store, which asks first.
     */
    #[Computed]
    public ClosureLazy|PageActionData $clearStore {
        get => DataResolver::lazyReadOf($this->storePanel->clearAction(...));
    }

    /**
     * The events that change the values: of every script for one with a shared value, as each can start to use it.
     *
     * @return list<string>
     */
    private function storeEvents(): array
    {
        $script = $this->request->record();
        $place = RecordReference::to(Script::class, $script->id);
        $cleared = DataResolver::broadcastNamesAt([ScriptStoreEvent::class], [$place]);

        $sharedPlaces = array_map(
            static fn (StoreNode $store): RecordReference => new RecordReference('sharedStore', $store->name),
            $script->sharedStores(),
        );

        if ($sharedPlaces === []) {
            $changed = DataResolver::broadcastNamesAt([ScriptEvent::class, ScriptStoreValueEvent::class], [$place]);

            return [...$changed, ...$cleared];
        }

        return [
            DataResolver::broadcastNameOf(ScriptEvent::class),
            ...DataResolver::broadcastNamesAt([ScriptStoreValueEvent::class], [$place, ...$sharedPlaces]),
            ...$cleared,
        ];
    }
}

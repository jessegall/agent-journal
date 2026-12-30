<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Pages;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PageActionData;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Core\Agents\Http\Layouts\AgentPanelPageLayout;
use Domain\Core\Agents\Models\Agent;
use Domain\Scripts\Data\ScriptStorePanelData;
use Domain\Scripts\Http\Requests\AgentStoreRequest;
use Domain\Scripts\Http\Resolvers\AgentStorePanelDataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An agent with what scripts keep for it beside it.
 */
#[TypeScript]
#[PanelComponent('components/reader/ScriptStorePanel')]
#[ChildScreen('store', 'agents.store', 'scripts.pages.store.label', Icon::Records, 10)]
#[PageRequest(AgentStoreRequest::class)]
#[Policy(Agent::class, Authorize::Read)]
final class AgentStorePage extends AgentPanelPageLayout
{
    #[Hidden, FromContainer(AgentStorePanelDataResolver::class)]
    public AgentStorePanelDataResolver $storePanel;

    /**
     * What scripts keep for this agent, reloaded for its own values and listed scripts.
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

<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\AppContext\Resolvers\InstallationDataResolver;
use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\AppContext\Resolvers\NavigationCurrentResolver;
use App\Http\AppContext\Resolvers\NavigationDataResolver;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use App\Http\AppContext\Resolvers\ShellDataResolver;
use App\Http\AppContext\Resolvers\SystemDataResolver;
use App\Http\AppContext\Resolvers\UpdateBarDataResolver;
use App\Http\AppContext\Resolvers\ViewerDataResolver;
use App\Http\Attributes\DataResolver;
use App\Http\Data\UpdateBarData;
use App\Http\Menus\Data\MenuReplyData;
use Inertia\LiveProp;
use Inertia\OnceProp;
use Inertia\OptionalProp;
use Inertia\ProvidesInertiaProperties;
use Inertia\RenderContext;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every signed-in page receives beside its own props: the installation, the viewer and the frame's texts, sent
 * once per client, as is the side navigation, the entries of it the page stands under, the journal's own state, and the update the journal works on.
 */
#[TypeScript]
final class AppContextData extends JournalData implements ProvidesInertiaProperties
{
    #[DataResolver(InstallationDataResolver::class)]
    public OnceProp|InstallationData $installation;

    #[DataResolver(ViewerDataResolver::class)]
    public OnceProp|ViewerData $viewer;

    #[DataResolver(ShellDataResolver::class)]
    public OnceProp|ShellData $shell;

    #[DataResolver(NavigationDataResolver::class)]
    public OnceProp|NavigationData $navigation;

    /**
     * The keys of the side navigation's entries the page stands under, its own entry last.
     *
     * @var ClosureLazy|list<string>
     */
    #[DataResolver(NavigationCurrentResolver::class)]
    public ClosureLazy|array $navigationCurrent;

    /**
     * The journal's own version and whether an update works, read again whenever the updater reports a change.
     */
    #[DataResolver(SystemDataResolver::class, reloadSignals: [UpdateEvent::class])]
    public LiveProp|SystemData $system;

    /**
     * The update the journal works on or finished lately, shown above every page and read again whenever the updater
     * reports a change; none when no update shows.
     *
     * @var LiveProp|Option<UpdateBarData>
     */
    #[DataResolver(UpdateBarDataResolver::class, reloadSignals: [UpdateEvent::class])]
    public LiveProp|Option $updateBar;

    /**
     * The records the search palette lists for the words a partial reload sends; read only when requested.
     *
     * @var list<SearchResultData>
     */
    #[DataCollectionOf(SearchResultData::class)]
    #[DataResolver(SearchResultsResolver::class)]
    public OptionalProp|array $searchResults;

    /**
     * The menu an opening requests, read only when a menu opens.
     */
    #[DataResolver(MenuReplyResolver::class)]
    public OptionalProp|MenuReplyData $menuReply;

    /**
     * The drivers an agent may start on; none until drivers are rebuilt as a page part.
     *
     * @var list<array<string, mixed>>
     */
    public array $drivers = [];

    /**
     * The accounts a start may use; none until accounts are rebuilt as a page part.
     *
     * @var list<array<string, mixed>>
     */
    public array $startAccounts = [];

    /**
     * The context as the props every page shares, each property a top-level prop of its own.
     *
     * @param  RenderContext  $context
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperties(RenderContext $context): array
    {
        return $this->toArray();
    }
}

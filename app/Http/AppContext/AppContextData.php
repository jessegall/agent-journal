<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use App\Engine\Health\Events\HealthEvent;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Events\SettingEvent;
use App\Engine\Updates\Events\UpdateEvent;
use App\Http\AppContext\Resolvers\ChartReplyResolver;
use App\Http\AppContext\Resolvers\HealthSummaryResolver;
use App\Http\AppContext\Resolvers\InstallationDataResolver;
use App\Http\AppContext\Resolvers\MenuReplyResolver;
use App\Http\AppContext\Resolvers\NavigationCountsResolver;
use App\Http\AppContext\Resolvers\NavigationCurrentResolver;
use App\Http\AppContext\Resolvers\NavigationDataResolver;
use App\Http\AppContext\Resolvers\NavigationRowsResolver;
use App\Http\AppContext\Resolvers\SearchChatsResolver;
use App\Http\AppContext\Resolvers\SearchResultsResolver;
use App\Http\AppContext\Resolvers\SearchWritersResolver;
use App\Http\AppContext\Resolvers\ShellDataResolver;
use App\Http\AppContext\Resolvers\SpotlightSearchResolver;
use App\Http\AppContext\Resolvers\SystemDataResolver;
use App\Http\AppContext\Resolvers\UpdateBarDataResolver;
use App\Http\AppContext\Resolvers\ViewerDataResolver;
use App\Http\Attributes\DataResolver;
use App\Http\Charts\ChartReplyData;
use App\Http\Data\Health\HealthSummaryData;
use App\Http\Data\UpdateBarData;
use App\Http\Menus\Data\MenuReplyData;
use App\Http\Spotlight\Data\SearchChatData;
use App\Http\Spotlight\Data\SearchWriterData;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Data\SpotlightSearchData;
use App\Http\Spotlight\SpotlightResolver;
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
 * What every signed-in page receives beside its own props: the viewer, the frame's texts and the side navigation once
 * per client, and the installation, the entries it stands under, the journal's own state and the update it works on.
 */
#[TypeScript]
final class AppContextData extends JournalData implements ProvidesInertiaProperties
{
    /**
     * The least time between two reads of the rows and the numbers, as many records can change at once.
     */
    private const int ROWS_PAUSE_MILLISECOND_MINIMUM = 2_000;

    /**
     * The journal's name, version and host, read again when a setting changes, as the name is one.
     */
    #[DataResolver(InstallationDataResolver::class, reloadSignals: [SettingEvent::class])]
    public LiveProp|InstallationData $installation;

    #[DataResolver(ViewerDataResolver::class)]
    public OnceProp|ViewerData $viewer;

    #[DataResolver(ShellDataResolver::class)]
    public OnceProp|ShellData $shell;

    /**
     * The side navigation, got once and read again as a feature is switched or what a user sees changes.
     */
    #[DataResolver(NavigationDataResolver::class)]
    public OnceProp|LiveProp|NavigationData $navigation;

    /**
     * The rows the domains make of their records for the side navigation, by the key of their source. A browser gets them
     * once, and reads them again only after an event their source names.
     *
     * @var OnceProp|LiveProp|array<string, list<NavigationRowData>>
     */
    #[DataResolver(NavigationRowsResolver::class, reloadPauseMilliseconds: new Some(self::ROWS_PAUSE_MILLISECOND_MINIMUM))]
    public OnceProp|LiveProp|array $navigationRows;

    /**
     * The numbers behind pages of the side navigation, by the name of each page's route. A browser gets them once, and
     * reads them again only after an event their source names.
     *
     * @var OnceProp|LiveProp|array<string, NavigationCountData>
     */
    #[DataResolver(NavigationCountsResolver::class, reloadPauseMilliseconds: new Some(self::ROWS_PAUSE_MILLISECOND_MINIMUM))]
    public OnceProp|LiveProp|array $navigationCounts;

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
     * The alerts on the journal's health, read again whenever one shows, ends or is kept quiet, or a setting changes; none
     * for a user who does not own the journal.
     *
     * @var LiveProp|Option<HealthSummaryData>
     */
    #[DataResolver(HealthSummaryResolver::class, reloadSignals: [HealthEvent::class, SettingEvent::class])]
    public LiveProp|Option $health;

    /**
     * The records the search palette lists for the words a partial reload sends; read only when requested.
     *
     * @var list<SearchResultData>
     */
    #[DataCollectionOf(SearchResultData::class)]
    #[DataResolver(SearchResultsResolver::class)]
    public OptionalProp|array $searchResults;

    /**
     * What the search box shows for the words and filters a partial reload sends; read only when requested.
     */
    #[DataResolver(SpotlightSearchResolver::class)]
    public OptionalProp|SpotlightSearchData $spotlightSearch;

    /**
     * The chats the search box can look inside, read when its list opens.
     *
     * @var list<SearchChatData>
     */
    #[DataCollectionOf(SearchChatData::class)]
    #[DataResolver(SearchChatsResolver::class)]
    public OptionalProp|array $searchChats;

    /**
     * The people and agents the search box can ask for, read when their list opens.
     *
     * @var list<SearchWriterData>
     */
    #[DataCollectionOf(SearchWriterData::class)]
    #[DataResolver(SearchWritersResolver::class)]
    public OptionalProp|array $searchWriters;

    /**
     * The pages, settings and actions of the Spotlight, read when it opens.
     *
     * @var list<SpotlightItemData>
     */
    #[DataResolver(SpotlightResolver::class)]
    #[DataCollectionOf(SpotlightItemData::class)]
    public OptionalProp|array $spotlight;

    /**
     * The menu an opening requests, read only when a menu opens.
     */
    #[DataResolver(MenuReplyResolver::class)]
    public OptionalProp|MenuReplyData $menuReply;

    /**
     * The numbers of the chart lines a page asks for, read only when a chart shows.
     */
    #[DataResolver(ChartReplyResolver::class)]
    public OptionalProp|ChartReplyData $chartReply;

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

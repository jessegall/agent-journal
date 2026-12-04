<?php

declare(strict_types=1);

namespace App\Http\Pages\AppContext;

use App\Access\Contracts\SharePolicy;
use App\Access\Dtos\InboxMemberAuthority;
use App\Accounts\AccountList;
use App\Accounts\Data\EligibleAccountsData;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Actors\CurrentUser;
use App\Bus\Contracts\CommandRefusal;
use App\Drivers\Data\DriverLookData;
use App\Drivers\DriverService;
use App\Http\AppContextFreshness;
use App\Http\ContextLazy;
use App\Http\Contracts\LivePageProps;
use App\Http\Data\InstallationData;
use App\Http\Data\InstallationUpdateNoticeData;
use App\Http\Data\ViewerData;
use App\Http\Dtos\LiveListeners;
use App\Http\Enums\PageData;
use App\Http\Enums\ViewerType;
use App\Http\InstallationUpdates;
use App\Http\Navigation\Contracts\NavigationRecords;
use App\Http\Navigation\Data\NavigationCountsData;
use App\Http\Navigation\Data\NavigationData;
use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\Resolvers\CurrentUserResolver;
use App\Installation\Contracts\AppContext;
use App\Problems\Data\ProblemConsoleData;
use App\Problems\Data\ProblemHelpData;
use App\Problems\Data\ProblemSummaryData;
use App\Problems\Data\ProblemTransitionsData;
use App\Problems\Dtos\ProblemCursor;
use App\Problems\Dtos\ProblemHistoryView;
use App\Problems\Dtos\ProblemPicker;
use App\Problems\Dtos\ProblemView;
use App\Problems\Problem\ProblemAccess;
use App\Problems\Problem\ProblemConsoleRead;
use App\Problems\Problem\ProblemHelp;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectSelectionType;
use App\Settings\Contracts\SettingsRepository;
use App\Settings\CoreSettings;
use Illuminate\Http\Request;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What every page receives beside its own page object, by who views it: a guest sees the installation's name and
 * version, the owner its problems, the driver looks, the navigation with its counts and the projects to choose, and an
 * inbox member the driver looks and the navigation. Shared by the Inertia middleware for every page.
 */
#[TypeScript]
final class AppContextData extends Data
{
    private const string COUNTS_GROUP = 'navigation-counts';

    public Lazy|InstallationData $installation;

    public Lazy|ViewerData $viewer;

    public Lazy|ShellData|Optional $shell;

    /**
     * The updater's last update, for the update bar on every page; left out on a journal no updater installs.
     */
    public Lazy|InstallationUpdateNoticeData|Optional $update;

    public Lazy|Optional|string $toolCallsVersion;

    /**
     * @var Lazy|list<DriverLookData>
     */
    public Lazy|array $drivers;

    /**
     * For the owner, each driver's accounts a new agent may start on, with the model and effort each starts at.
     *
     * @var Lazy|list<EligibleAccountsData>|Optional
     */
    public Lazy|array|Optional $startAccounts;

    // The stable code of the refusal the last form was answered with, when it was refused.
    public string|Optional $refusalCode;

    public Lazy|NavigationData|Optional $navigation;

    public Lazy|NavigationCountsData|Optional $navigationCounts;

    /**
     * @var list<ProjectData>|Optional
     */
    #[DataCollectionOf(ProjectData::class)]
    public array|Optional $projects;

    // The chosen project's id; null while All projects are shown.
    public string|Optional|null $selectedProject;

    /**
     * For the owner, the problems pill's counts, read again on every page change.
     */
    public Lazy|ProblemSummaryData|Optional $problemSummary;

    public Lazy|ProblemConsoleData|Optional $problemConsole;

    public Lazy|ProblemHelpData|Optional $problemHelp;

    public Lazy|ProblemConsoleData|Optional $problemHistory;

    public Lazy|ProblemTransitionsData|Optional $problemTransitions;

    private ViewerType $type;

    // What rarely changes is sent with the first page and kept by the browser, sent again once a route changed it.
    private bool $isStale;

    // Each viewer keeps its own copy: a sign-in or a sign-out never shows the one kept for another.
    private readonly string $viewerKey;

    /**
     * @param  Option<CurrentUser>  $user
     */
    public function __construct(
        // ----------[ Input ]----------

        #[Hidden]
        public readonly Request $request,

        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SettingsRepository::class)]
        public readonly SettingsRepository $settings,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, Resolver(CurrentUserResolver::class)]
        public readonly Option $user,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(NavigationRecords::class)]
        public readonly NavigationRecords $navigationRecords,
        #[Hidden, FromContainer(SharePolicy::class)]
        public readonly SharePolicy $sharing,
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $context,
        #[Hidden, FromContainer(LivePageProps::class)]
        public readonly LivePageProps $live,
        #[Hidden, FromContainer(InstallationUpdates::class)]
        public readonly InstallationUpdates $updates,
        #[Hidden, FromContainer(DriverService::class)]
        public readonly DriverService $driverService,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accountList,
        #[Hidden, FromContainer(ProjectDirectory::class)]
        public readonly ProjectDirectory $projectDirectory,
        #[Hidden, FromContainer(CurrentProject::class)]
        public readonly CurrentProject $selection,
        #[Hidden, FromContainer(AppContextFreshness::class)]
        public readonly AppContextFreshness $freshness,
        #[Hidden, FromContainer(ProblemAccess::class)]
        public readonly ProblemAccess $problemAccess,
        #[Hidden, FromContainer(ProblemConsoleRead::class)]
        public readonly ProblemConsoleRead $problems,
        #[Hidden, FromContainer(ProblemHelp::class)]
        public readonly ProblemHelp $problemHelpRead,
    ) {
        $this->type = $this->resolveViewerType();
        $this->isStale = $this->freshness->isStale($this->request);

        $this->viewerKey = $this->user
            ->map(fn (CurrentUser $signedIn) => "{$this->type->value}.{$signedIn->id}")
            ->getOrElse('guest');

        $this->installation = ContextLazy::once(
            fn () => $this->resolveInstallation(),
            $this->isStale,
            "installation.{$this->viewerKey}",
        );

        $this->viewer = ContextLazy::always(fn () => $this->resolveViewer());

        $this->shell = $this->user
            ->map(fn () => ContextLazy::once($this->resolveShell(...), $this->isStale, "shell.{$this->viewerKey}"))
            ->getOrElse(Optional::create());

        $this->update = $this->user
            ->map(fn (CurrentUser $signedIn) => $this->liveInstallationUpdate($signedIn))
            ->getOrElse(Optional::create());

        $this->toolCallsVersion = $this->ownerUser()
            ->map(fn () => ContextLazy::resolved($this->live->version(PageData::ToolCalls)))
            ->getOrElse(Optional::create());

        $this->drivers = ContextLazy::once(
            fn () => $this->resolveDrivers(),
            $this->isStale,
            "drivers.{$this->viewerKey}",
        );

        $this->startAccounts = $this->resolveStartAccounts();

        $this->refusalCode = $this->resolveRefusalCode();
        $this->navigation = $this->resolveNavigation();
        $this->navigationCounts = $this->resolveNavigationCounts();
        $this->projects = $this->resolveProjects();
        $this->selectedProject = $this->resolveSelectedProject();

        $this->problemSummary = $this->ownerProblems($this->liveProblemSummary(...));

        $this->problemConsole = $this->ownerProblems($this->problemConsole(...));

        $this->problemHelp = $this->ownerProblems($this->problemHelp(...));

        $this->problemHistory = $this->ownerProblems($this->problemHistory(...));

        $this->problemTransitions = $this->ownerProblems($this->problemTransitions(...));
    }

    // ----------[ Resolvers ]----------

    /**
     * No one signed in is a guest; a signed-in user is an inbox member when its sign-in gave it the inbox-only
     * authority, and the owner otherwise.
     */
    private function resolveViewerType(): ViewerType
    {
        return match (true) {
            $this->user->isEmpty() => ViewerType::Guest,
            $this->actors->hasActor() && $this->actors->authority() instanceof InboxMemberAuthority => ViewerType::InboxMember,
            default => ViewerType::Owner,
        };
    }

    private function resolveShell(): ShellData
    {
        return ShellData::from([
            'breadcrumbLabel' => 'Breadcrumb',
            'actionsLabel' => 'Shell actions',
            'projectsLabel' => 'Projects',
            'chooseProjectLabel' => 'Choose the project you see',
            'allProjects' => 'All projects',
            'allProjectsHint' => 'every project and Global',
            'searchLabel' => 'Search',
            'searchResultsLabel' => 'Search results',
            'filterLabel' => 'Filter by type',
            'filterActiveLabel' => 'Filter: {type}',
            'searchInLabel' => 'Search in',
            'allRecordsLabel' => 'All records',
            'searchingOnlyLabel' => 'Searching only',
            'removeFilterLabel' => 'Remove the filter',
            'filteredPlaceholder' => 'Search {type}',
            'searchHint' => 'Type at least two characters to search.',
            'commandsLabel' => 'Open commands',
            'keyboardHelpLabel' => 'Keyboard help',
            'showPageNames' => 'Show the page names',
            'hidePageNames' => 'Hide the page names',
            'schemeLabel' => 'Color scheme',
            'schemes' => ['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'],
            'fullScreenLabel' => 'Full screen',
            'reconnecting' => 'Reconnecting…',
            'retry' => 'Retry',
            'signOut' => PageActionData::visit('Sign out', route('logout', absolute: false)),
        ]);
    }

    private function resolveInstallation(): InstallationData
    {
        return InstallationData::from([
            'name' => $this->settings->string($this->core->displayName),
            'version' => $this->context->version(),
            'host' => $this->context->host(),
            'isHosted' => $this->context->isHosted(),
            'isDevelopment' => $this->context->isDevelopment(),
        ]);
    }

    private function resolveViewer(): ViewerData
    {
        return ViewerData::from([
            'type' => $this->type,
            'id' => $this->user->map(fn (CurrentUser $signedIn) => $signedIn->id)->getOrElse(Optional::create()),
            'name' => $this->user->map(fn (CurrentUser $signedIn) => $signedIn->name)->getOrElse(Optional::create()),
            'canShare' => $this->user
                ->map(fn (CurrentUser $signedIn) => $this->sharing->canManage(ActorReference::forUser($signedIn->id)))
                ->getOrElse(false),
        ]);
    }

    /**
     * The drivers the journal has, by key and name; a guest is shown none.
     *
     * @return list<DriverLookData>
     */
    private function resolveDrivers(): array
    {
        if ($this->type === ViewerType::Guest) {
            return [];
        }

        return array_map(DriverLookData::fromDriver(...), $this->driverService->all());
    }

    private function resolveRefusalCode(): string|Optional
    {
        $code = $this->request->session()->get(CommandRefusal::CODE_FLASH_KEY);

        if (is_string($code)) {
            return $code;
        }

        return Optional::create();
    }

    private function resolveNavigation(): Lazy|Optional
    {
        return $this->user
            ->map($this->liveNavigation(...))
            ->getOrElse(Optional::create());
    }

    /**
     * An inbox member is shown no journal counts: it sees only the inboxes it is in.
     */
    private function resolveNavigationCounts(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map($this->liveNavigationCounts(...))
            ->getOrElse(Optional::create());
    }

    /**
     * The projects the owner may choose; no one else chooses.
     *
     * @return list<ProjectData>|Optional
     */
    private function resolveProjects(): array|Optional
    {
        if ($this->type !== ViewerType::Owner) {
            return Optional::create();
        }

        return $this->projectDirectory->listed();
    }

    private function resolveSelectedProject(): string|Optional|null
    {
        if ($this->type !== ViewerType::Owner) {
            return Optional::create();
        }

        $selection = $this->selection->selection();

        if ($selection->type === ProjectSelectionType::Project) {
            return $selection->projectId();
        }

        return null;
    }

    // ----------[ Internals ]----------

    private function resolveStartAccounts(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map($this->liveStartAccounts(...))
            ->getOrElse(Optional::create());
    }

    /**
     * The signed-in owner; an inbox member or a guest is none.
     *
     * @return Option<CurrentUser>
     */
    private function ownerUser(): Option
    {
        return $this->user->filter(fn () => $this->type === ViewerType::Owner);
    }

    /**
     * One of the owner's problems props, the summary live with every page and the rest only when a partial reload
     * asks; anyone else, an inbox member included, gets none, before any query is built.
     *
     * @param  callable(ActorReference): Lazy  $prop
     */
    private function ownerProblems(callable $prop): Lazy|Optional
    {
        if (! $this->problemAccess->isOwner()) {
            return Optional::create();
        }

        return $prop($this->actors->actor());
    }

    private function liveProblemSummary(ActorReference $owner): ContextLazy
    {
        $listeners = LiveListeners::pageChanges($owner->actorId());

        return ContextLazy::live(fn () => $this->problems->summary($owner), $listeners);
    }

    private function liveInstallationUpdate(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListeners::forData($signedIn->id, PageData::InstallationUpdate);

        return ContextLazy::live($this->readInstallationUpdate(...), $listeners);
    }

    private function readInstallationUpdate(): InstallationUpdateNoticeData
    {
        $last = $this->updates->last();

        return InstallationUpdateNoticeData::from([
            'isAvailable' => $last->isDefined(),
            'current' => $last->getOrElse(Optional::create()),
        ]);
    }

    private function liveNavigation(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListeners::pageChanges($signedIn->id);

        return ContextLazy::live(fn () => $this->navigationRecords->tree($this->request), $listeners);
    }

    private function liveNavigationCounts(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListeners::pageChanges($signedIn->id);

        return ContextLazy::deferredLive(fn () => $this->navigationRecords->counts(), self::COUNTS_GROUP, $listeners);
    }

    private function liveStartAccounts(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListeners::pageChanges($signedIn->id);

        return ContextLazy::live(fn () => $this->accountList->forStarts(), $listeners);
    }

    private function problemConsole(ActorReference $owner): ContextLazy
    {
        return ContextLazy::optional(
            fn () => $this->problems->console($owner, ProblemView::fromRequest($this->request, $owner)),
        );
    }

    private function problemHelp(ActorReference $owner): ContextLazy
    {
        return ContextLazy::optional(
            fn () => $this->problemHelpRead->page($owner, ProblemPicker::fromRequest($this->request, $owner)),
        );
    }

    private function problemHistory(ActorReference $owner): ContextLazy
    {
        return ContextLazy::optional(
            fn () => $this->problems->history($owner, ProblemHistoryView::fromRequest($this->request, $owner)),
        );
    }

    private function problemTransitions(ActorReference $owner): ContextLazy
    {
        return ContextLazy::optional(
            fn () => $this->problems->transitions($owner, ProblemCursor::fromRequest($this->request)),
        );
    }
}

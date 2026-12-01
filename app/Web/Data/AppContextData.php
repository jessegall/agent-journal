<?php

declare(strict_types=1);

namespace App\Web\Data;

use App\Access\Contracts\SharePolicy;
use App\Accounts\Contracts\StartAccounts;
use App\Accounts\Data\AccountNoticesData;
use App\Accounts\Data\EligibleAccountsData;
use App\Actors\Contracts\CurrentActor;
use App\Actors\Contracts\CurrentUserResolver;
use App\Actors\CurrentUser;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Contracts\InstalledVersion;
use App\Agents\Drivers\Data\DriverLookData;
use App\Bus\Contracts\CommandRefusal;
use App\Models\Accounts\AccountNotice;
use App\Models\Projects\Host;
use App\Navigation\Contracts\NavigationRecords;
use App\Navigation\Data\NavigationCountsData;
use App\Navigation\Data\NavigationData;
use App\Problems\Data\ProblemConsoleData;
use App\Problems\Data\ProblemHelpData;
use App\Problems\Data\ProblemSummaryData;
use App\Problems\Data\ProblemTransitionsData;
use App\Problems\ProblemAccess;
use App\Problems\ProblemConsoleRead;
use App\Problems\ProblemHelp;
use App\Problems\Values\ProblemCursor;
use App\Problems\Values\ProblemHistoryView;
use App\Problems\Values\ProblemPicker;
use App\Problems\Values\ProblemView;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationPageData;
use App\Projects\Enums\ProjectSelectionType;
use App\Projects\Values\LocationQuery;
use App\Settings\Contracts\SettingsResolver;
use App\Settings\CoreSettings;
use App\Support\ActorReference;
use App\Values\DriverFamily;
use App\Values\InboxMemberAuthority;
use App\Web\AppContextFreshness;
use App\Web\ContextLazy;
use App\Web\Enums\ViewerType;
use App\Web\Values\LiveListeners;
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
 * version, the owner its Problems, the driver looks, the navigation with its counts and the projects to choose, and an
 * inbox member the driver looks and the navigation. Shared by the Inertia middleware for every page.
 */
#[TypeScript]
final class AppContextData extends Data
{
    private const string COUNTS_GROUP = 'navigation-counts';

    public readonly Lazy|InstallationData $installation;

    public readonly Lazy|ViewerData $viewer;

    /**
     * @var Lazy|list<DriverLookData>
     */
    public readonly Lazy|array $drivers;

    // The stable code of the refusal the last form was answered with, when it was refused.
    public readonly string|Optional $refusalCode;

    public readonly Lazy|NavigationData|Optional $navigation;

    public readonly Lazy|NavigationCountsData|Optional $navigationCounts;

    /**
     * @var list<ProjectData>|Optional
     */
    #[DataCollectionOf(ProjectData::class)]
    public readonly array|Optional $projects;

    // The chosen project's id; null while All projects are shown.
    public readonly string|Optional|null $selectedProject;

    /**
     * For the owner, each driver family's accounts a new agent may start on and its default model.
     *
     * @var Lazy|list<EligibleAccountsData>|Optional
     */
    public readonly Lazy|array|Optional $startAccounts;

    /**
     * For the owner, the open account notices the bar shows on every page, read again on every page change.
     */
    public readonly Lazy|AccountNoticesData|Optional $accountNotices;

    /**
     * For the owner, the Problems pill's counts, read again on every page change.
     */
    public readonly Lazy|ProblemSummaryData|Optional $problemSummary;

    public readonly Lazy|ProblemConsoleData|Optional $problemConsole;

    public readonly Lazy|ProblemHelpData|Optional $problemHelp;

    public readonly Lazy|ProblemConsoleData|Optional $problemHistory;

    public readonly Lazy|ProblemTransitionsData|Optional $problemTransitions;

    /**
     * For the owner, one page of the places a new agent may start in, only when a partial reload asks for it.
     */
    public readonly Lazy|ProjectLocationPageData|Optional $startLocations;

    /** @var Option<CurrentUser> */
    private readonly Option $user;

    private readonly ViewerType $type;

    // What rarely changes is sent with the first page and kept by the browser, sent again once a route changed it.
    private readonly bool $isStale;

    // Each viewer keeps its own copy: a sign-in or a sign-out never shows the one kept for another.
    private readonly string $viewerKey;

    public function __construct(
        // ----------[ Input ]----------

        #[Hidden]
        public readonly Request $request,

        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(SettingsResolver::class)]
        public readonly SettingsResolver $settings,
        #[Hidden, FromContainer(CoreSettings::class)]
        public readonly CoreSettings $core,
        #[Hidden, FromContainer(CurrentUserResolver::class)]
        public readonly CurrentUserResolver $users,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(NavigationRecords::class)]
        public readonly NavigationRecords $navigationRecords,
        #[Hidden, FromContainer(SharePolicy::class)]
        public readonly SharePolicy $sharing,
        #[Hidden, FromContainer(InstalledVersion::class)]
        public readonly InstalledVersion $version,
        #[Hidden, FromContainer(DriverCatalogue::class)]
        public readonly DriverCatalogue $driverCatalogue,
        #[Hidden, FromContainer(ProjectDirectory::class)]
        public readonly ProjectDirectory $projectDirectory,
        #[Hidden, FromContainer(CurrentProject::class)]
        public readonly CurrentProject $selection,
        #[Hidden, FromContainer(AppContextFreshness::class)]
        public readonly AppContextFreshness $freshness,
        #[Hidden, FromContainer(StartAccounts::class)]
        public readonly StartAccounts $starts,
        #[Hidden, FromContainer(ProblemAccess::class)]
        public readonly ProblemAccess $problemAccess,
        #[Hidden, FromContainer(ProblemConsoleRead::class)]
        public readonly ProblemConsoleRead $problems,
        #[Hidden, FromContainer(ProblemHelp::class)]
        public readonly ProblemHelp $problemHelpRead,
    ) {
        $this->user = $this->users->currentUser();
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

        $this->drivers = ContextLazy::once(
            fn () => $this->resolveDrivers(),
            $this->isStale,
            "drivers.{$this->viewerKey}",
        );

        $this->refusalCode = $this->resolveRefusalCode();
        $this->navigation = $this->resolveNavigation();
        $this->navigationCounts = $this->resolveNavigationCounts();
        $this->projects = $this->resolveProjects();
        $this->selectedProject = $this->resolveSelectedProject();
        $this->startAccounts = $this->resolveStartAccounts();
        $this->accountNotices = $this->resolveAccountNotices();
        $this->startLocations = $this->resolveStartLocations();

        $this->problemSummary = $this->ownerProblems(fn (ActorReference $owner) => ContextLazy::live(
            fn () => $this->problems->summary($owner),
            LiveListeners::pageChanges($owner->actorId()),
        ));

        $this->problemConsole = $this->ownerProblems(fn (ActorReference $owner) => ContextLazy::optional(
            fn () => $this->problems->console($owner, ProblemView::fromRequest($this->request, $owner)),
        ));

        $this->problemHelp = $this->ownerProblems(fn (ActorReference $owner) => ContextLazy::optional(
            fn () => $this->problemHelpRead->page($owner, ProblemPicker::fromRequest($this->request, $owner)),
        ));

        $this->problemHistory = $this->ownerProblems(fn (ActorReference $owner) => ContextLazy::optional(
            fn () => $this->problems->history($owner, ProblemHistoryView::fromRequest($this->request, $owner)),
        ));

        $this->problemTransitions = $this->ownerProblems(fn (ActorReference $owner) => ContextLazy::optional(
            fn () => $this->problems->transitions($owner, ProblemCursor::fromRequest($this->request)),
        ));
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

    private function resolveInstallation(): InstallationData
    {
        return InstallationData::from([
            'name' => $this->settings->string($this->core->displayName),
            'version' => $this->version->label(),
            'canRunOnMachine' => $this->type === ViewerType::Owner && Host::hasMachineHost(),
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
     * How each registered driver family is shown; a guest is shown none.
     *
     * @return list<DriverLookData>
     */
    private function resolveDrivers(): array
    {
        if ($this->type === ViewerType::Guest) {
            return [];
        }

        return array_map(
            fn (DriverFamily $family) => DriverLookData::fromDriverFamily($family),
            $this->driverCatalogue->families(),
        );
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
            ->map(fn (CurrentUser $signedIn) => ContextLazy::live(
                fn () => $this->navigationRecords->tree($this->request),
                LiveListeners::pageChanges($signedIn->id),
            ))
            ->getOrElse(Optional::create());
    }

    /**
     * An inbox member is shown no journal counts: it sees only the inboxes it is in.
     */
    private function resolveNavigationCounts(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map(fn (CurrentUser $signedIn) => ContextLazy::deferredLive(
                fn () => $this->navigationRecords->counts(),
                self::COUNTS_GROUP,
                LiveListeners::pageChanges($signedIn->id),
            ))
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

    private function resolveStartAccounts(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map(fn (CurrentUser $signedIn) => ContextLazy::onceLive(
                fn () => $this->starts->forMainAgentStart(),
                $this->isStale,
                $this->starts->isAgentStartReady()
                    ? "startAccounts.{$this->viewerKey}"
                    : "startAccounts.settingUp.{$this->viewerKey}",
                LiveListeners::pageChanges($signedIn->id),
            ))
            ->getOrElse(Optional::create());
    }

    private function resolveAccountNotices(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map(fn (CurrentUser $signedIn) => ContextLazy::live(
                fn () => AccountNoticesData::from(['notices' => AccountNotice::findOpenNotices()]),
                LiveListeners::pageChanges($signedIn->id),
            ))
            ->getOrElse(Optional::create());
    }

    /**
     * The places a new agent may start in, read only when the new conversation dialog reloads them.
     */
    private function resolveStartLocations(): Lazy|Optional
    {
        return $this->ownerUser()
            ->map(fn () => ContextLazy::optional(
                fn () => LocationQuery::fromRequest($this->request, $this->actors->actor())->pageIn($this->projectDirectory),
            ))
            ->getOrElse(Optional::create());
    }

    // ----------[ Internals ]----------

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
     * One of the owner's Problems props, the summary live with every page and the rest only when a partial reload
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
}

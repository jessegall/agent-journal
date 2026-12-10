<?php

declare(strict_types=1);

namespace App\Http\Pages\AppContext;

use App\Access\Dtos\InboxMemberAuthority;
use App\Accounts\AccountList;
use App\Accounts\Data\EligibleAccountsData;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Drivers\Data\DriverLookData;
use App\Drivers\DriverService;
use App\Http\Actors\CurrentUser;
use App\Http\Attributes\DataResolver;
use App\Http\ContextLazy;
use App\Http\Data\InstallationData;
use App\Http\Data\InstallationUpdateNoticeData;
use App\Http\Data\ViewerData;
use App\Http\Dtos\LiveListenerList;
use App\Http\Enums\PageData;
use App\Http\Enums\ViewerType;
use App\Http\InstallationUpdateReader;
use App\Http\Navigation\Contracts\NavigationBuilder;
use App\Http\Navigation\Data\NavigationCountsData;
use App\Http\Navigation\Data\NavigationData;
use App\Http\Navigation\Enums\Icon;
use App\Http\Pages\ListPage\Data\PageActionData;
use App\Http\Pages\Projects\Resolvers\ProjectsDataResolver;
use App\Http\Pages\Resolvers\UserDataResolver;
use App\Http\Resolvers\Accounts\LabelledAccountsResolver;
use App\Http\Sharing\NotificationSnapshot;
use App\Http\ViewerScope;
use App\Installation\Contracts\AppContext;
use App\Notifications\Data\NotificationPage;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectSelectionType;
use App\Settings\Contracts\SettingsSource;
use App\Settings\CoreSettingCatalogue;
use App\Sharing\Models\Share;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Support\Header;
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
 * version, the owner the driver looks, the navigation with its counts and the projects to choose, and an inbox member
 * the driver looks and the navigation. Shared by the Inertia middleware for every page.
 */
#[TypeScript]
final class AppContextData extends Data
{
    /**
     * The header a recovery visit sends its id in.
     */
    public const string RECOVERY_HEADER = 'X-Journal-Recovery';

    public Lazy|InstallationData $installation;

    public Lazy|ViewerData $viewer;

    public Lazy|ShellData|Optional $shell;

    /**
     * The updater's last update, for the update bar on every page; left out on a journal no updater installs.
     */
    public Lazy|InstallationUpdateNoticeData|Optional $update;

    /**
     * The head of the viewer's notifications on every visit, partial ones included: the exact unread count, the
     * version, the replay cursor and the newest receipts, read from one snapshot.
     */
    public Lazy|NotificationPage|Optional $notificationHead;

    /**
     * @var Lazy|list<DriverLookData>
     */
    public Lazy|array $drivers;

    /**
     * For the owner, each driver's accounts a new agent may start on, with the model and effort each starts at.
     *
     * @var Lazy|list<EligibleAccountsData>
     */
    public Lazy|array $startAccounts;

    public Lazy|NavigationData|Optional $navigation;

    public Lazy|NavigationCountsData|Optional $navigationCounts;

    /**
     * @var Lazy|list<ProjectData>
     */
    #[DataCollectionOf(ProjectData::class)]
    public Lazy|array $projects;

    // The chosen project's id; null while All projects are shown.
    public Lazy|string|Optional|null $selectedProject;

    /**
     * The recoveryId of a full recovery visit by a signed-in viewer, echoed so the shell shows this answer only when it is
     * the one it asked for; it grants nothing.
     */
    public string|Optional $recoveryId;

    private ViewerType $type;

    /**
     * @param  Option<CurrentUser>  $user
     */
    public function __construct(
        #[Hidden]
        public readonly Request $request,
        #[Hidden, FromContainer(SettingsSource::class)]
        public readonly SettingsSource $settings,
        #[Hidden, FromContainer(CoreSettingCatalogue::class)]
        public readonly CoreSettingCatalogue $core,
        #[Hidden, DataResolver(UserDataResolver::class)]
        public readonly Option $user,
        #[Hidden, FromContainer(CurrentActor::class)]
        public readonly CurrentActor $actors,
        #[Hidden, FromContainer(NavigationBuilder::class)]
        public readonly NavigationBuilder $navigationRecords,
        #[Hidden, FromContainer(Gate::class)]
        public readonly Gate $gate,
        #[Hidden, FromContainer(AppContext::class)]
        public readonly AppContext $context,
        #[Hidden, FromContainer(InstallationUpdateReader::class)]
        public readonly InstallationUpdateReader $updates,
        #[Hidden, FromContainer(DriverService::class)]
        public readonly DriverService $driverService,
        #[Hidden, FromContainer(AccountList::class)]
        public readonly AccountList $accountList,
        #[Hidden, FromContainer(ProjectsDataResolver::class)]
        public readonly ProjectsDataResolver $projectChoices,
        #[Hidden, FromContainer(CurrentProject::class)]
        public readonly CurrentProject $selection,
        #[Hidden, FromContainer(NotificationSnapshot::class)]
        public readonly NotificationSnapshot $notificationSnapshot,
        #[Hidden, FromContainer(ViewerScope::class)]
        public readonly ViewerScope $scope,
    ) {
        $this->type = $this->resolveViewerType();

        $this->setViewerProps();
        $this->setNavigationProps();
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
            'keyboardHelpLabel' => 'Keyboard shortcuts',
            'expandSidebar' => 'Expand sidebar',
            'collapseSidebar' => 'Collapse sidebar',
            'accountLabel' => 'Account',
            'pagesLabel' => 'Pages',
            'ownerLabel' => 'Owner',
            'memberLabel' => 'Inbox member',
            'schemeLabel' => 'Appearance',
            'schemes' => ['system' => 'System', 'light' => 'Light', 'dark' => 'Dark'],
            'fullScreenLabel' => 'Full screen',
            'focusModeLabel' => 'Focus mode',
            'leaveFocusModeLabel' => 'Leave focus mode',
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
            'projectConnection' => [
                'heading' => 'Add project',
                'question' => 'Where is your project?',
                'connectingFolder' => 'Connecting the folder',
                'repository' => [
                    'title' => 'Connect a GitHub repository',
                    'description' => 'Clone a repository into a new project.',
                    'icon' => Icon::Github,
                    'heading' => 'Connect to GitHub',
                ],
                'folder' => [
                    'title' => 'Choose a folder',
                    'description' => 'Select a project from your files.',
                    'icon' => Icon::Project,
                    'heading' => 'Choose a folder',
                ],
                'cli' => [
                    'title' => 'Connect your local project',
                    'description' => 'Connect a project on your machine.',
                    'icon' => Icon::Laptop,
                    'heading' => 'Connect your local project',
                ],
                'instructions' => [
                    "Agents run in your project's folder on your machine.",
                    'They use your Claude Code or Codex login.',
                    'Push it later to also run it on the server.',
                ],
                'dialog' => [
                    'connectedTitle' => 'Project connected',
                    'connectedLine' => 'Agents can now work on it.',
                    'connectedMark' => 'Connected',
                    'clonedLine' => 'Cloned from GitHub',
                    'addingTitle' => 'Adding',
                    'repositoryWord' => 'repository',
                    'chooseRepositoryTitle' => 'Choose a repository',
                    'commandRefused' => 'The journal could not make a command: try again.',
                    'cloneStarting' => 'Starting the clone…',
                    'reportedFolder' => 'Reported folder',
                    'confirmRemoteHint' => 'Confirm the folder to link it from :machine as a project of its own.',
                    'confirmHint' => 'Confirm the folder and the updater will add it. The agent daemon restarts, '
                        .'so agents may be unavailable for a moment.',
                    'endedTitle' => 'This command stopped working',
                    'endedLine' => 'Choose a connection method to try again.',
                    'commandMaking' => 'Making the command…',
                    'waysLine' => 'Choose how to connect.',
                    'listedLabel' => 'Ready to add on this machine',
                    'connectAnother' => 'Connect another project',
                    'openProject' => 'Open project',
                    'chooseAnotherRepository' => 'Choose another repository',
                    'tryAgain' => 'Try again',
                    'stopClone' => 'Stop the clone',
                    'close' => 'Close',
                    'chooseAgain' => 'Wrong folder? Choose again',
                    'confirmFolder' => 'Confirm folder',
                    'newCommand' => 'Make a new command',
                    'cancel' => 'Cancel',
                    'back' => 'Back',
                ],
            ],
        ]);
    }

    /**
     * What the shown installation follows beside its host: its name, version and setup. A change sends it again.
     *
     * @return list<string|bool>
     */
    private function installationRevision(): array
    {
        return [
            $this->settings->string($this->core->displayName),
            $this->context->version(),
            $this->context->isHosted(),
            $this->context->isDevelopment(),
        ];
    }

    /**
     * The notification head of a signed-in viewer who acts as an actor, read again when its notifications change; a
     * guest has none.
     */
    private function notificationHeadOfViewer(): ContextLazy|Optional
    {
        return $this->user
            ->filter(fn () => $this->actors->hasActor())
            ->map($this->liveNotificationHead(...))
            ->getOrElse(Optional::create());
    }

    private function liveNotificationHead(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListenerList::forData($signedIn->id, PageData::Notifications);

        return ContextLazy::liveAlways($this->notificationSnapshot->head(...), $listeners);
    }

    /**
     * Whether the signed-in user may create and change shares.
     */
    private function canShare(CurrentUser $signedIn): bool
    {
        $user = ActorReference::forUser($signedIn->id);

        return $this->gate->forUser($user)->allows(AccessType::EditShares->ability(), Share::class);
    }

    private function resolveViewer(): ViewerData
    {
        return ViewerData::from([
            'type' => $this->type,
            'id' => $this->user->map(fn (CurrentUser $signedIn) => $signedIn->id)->getOrElse(Optional::create()),
            'name' => $this->user->map(fn (CurrentUser $signedIn) => $signedIn->name)->getOrElse(Optional::create()),
            'canShare' => $this->user
                ->map($this->canShare(...))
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
     * @return list<ProjectData>
     */
    private function resolveProjects(): array
    {
        if ($this->type !== ViewerType::Owner) {
            return [];
        }

        return $this->projectChoices->resolve();
    }

    private function resolveSelectedProject(): string|null
    {
        $selection = $this->selection->selection();

        if ($selection->type === ProjectSelectionType::Project) {
            return $selection->projectId();
        }

        return null;
    }

    /**
     * The id a recovery visit sent: only a signed-in viewer's full GET of a page carries one back, and only an id
     * shaped as a UUID.
     */
    private function resolveRecoveryId(): string|Optional
    {
        $recoveryId = (string) $this->request->headers->get(self::RECOVERY_HEADER);
        $isFullRead = $this->request->isMethod('GET') && ! $this->request->headers->has(Header::PARTIAL_COMPONENT);

        $isEchoed = $this->user->isDefined() && $isFullRead && Str::isUuid($recoveryId);

        if (! $isEchoed) {
            return Optional::create();
        }

        return $recoveryId;
    }

    // ----------[ Internals ]----------

    /** @return Lazy|list<EligibleAccountsData> */
    private function resolveStartAccounts(): Lazy|array
    {
        return $this->ownerUser()
            ->map($this->liveStartAccounts(...))
            ->getOrElse([]);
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

    private function liveInstallationUpdate(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListenerList::forData($signedIn->id, PageData::InstallationUpdate);

        return ContextLazy::live($this->readInstallationUpdate(...), $listeners);
    }

    private function readInstallationUpdate(): InstallationUpdateNoticeData
    {
        return $this->updates->notice();
    }

    private function liveNavigation(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListenerList::navigationChanges($signedIn->id);

        return ContextLazy::live(fn () => $this->navigationRecords->tree($this->request), $listeners);
    }

    private function liveNavigationCounts(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListenerList::navigationChanges($signedIn->id);

        return ContextLazy::live($this->navigationRecords->counts(...), $listeners);
    }

    private function liveStartAccounts(CurrentUser $signedIn): ContextLazy
    {
        $listeners = LiveListenerList::forData($signedIn->id, PageData::Accounts);

        return ContextLazy::live($this->startAccounts(...), $listeners);
    }

    /**
     * @return list<EligibleAccountsData>
     */
    private function startAccounts(): array
    {
        $accounts = LabelledAccountsResolver::now()->resolve();

        return $this->accountList->forStartsOf($accounts);
    }

    private function setViewerProps(): void
    {
        $key = $this->scope->key();
        $installationKey = $key->for('installation', $this->installationRevision());
        $driversKey = $key->for('drivers', $this->driverService->declaration());

        $this->installation = ContextLazy::once($this->resolveInstallation(...), $installationKey);

        $this->viewer = ContextLazy::always(fn () => $this->resolveViewer());

        $this->shell = $this->user
            ->map(fn () => ContextLazy::once($this->resolveShell(...), 'shell'))
            ->getOrElse(Optional::create());

        $this->update = $this->user
            ->map(fn (CurrentUser $signedIn) => $this->liveInstallationUpdate($signedIn))
            ->getOrElse(Optional::create());

        $this->notificationHead = $this->notificationHeadOfViewer();

        $this->drivers = ContextLazy::once($this->resolveDrivers(...), $driversKey);

        $this->startAccounts = $this->resolveStartAccounts();
    }

    private function setNavigationProps(): void
    {
        $this->navigation = $this->resolveNavigation();
        $this->navigationCounts = $this->resolveNavigationCounts();
        $this->projects = ContextLazy::value($this->resolveProjects(...));

        $this->selectedProject = $this->ownerUser()
            ->map(fn () => ContextLazy::always($this->resolveSelectedProject(...)))
            ->getOrElse(Optional::create());

        $this->recoveryId = $this->resolveRecoveryId();
    }
}

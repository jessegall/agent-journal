<?php

declare(strict_types=1);

namespace App\Web;

use App\Access\Contracts\SharePolicy;
use App\Accounts\Contracts\StartAccounts;
use App\Accounts\Data\EligibleAccountsData;
use App\Actors\Contracts\CurrentActor;
use App\Actors\Contracts\CurrentUserResolver;
use App\Actors\CurrentUser;
use App\Agents\Drivers\Contracts\DriverCatalogue;
use App\Agents\Drivers\Contracts\InstalledVersion;
use App\Agents\Drivers\Data\DriverLookData;
use App\Bus\Contracts\CommandRefusal;
use App\Hosts\HostLinkAlarms;
use App\Navigation\Contracts\NavigationRecords;
use App\Problems\Enums\InstallationFaultCode;
use App\Problems\ProblemAccess;
use App\Problems\ProblemConsoleRead;
use App\Problems\ProblemHelp;
use App\Problems\Values\InstallationService;
use App\Problems\Values\ProblemCursor;
use App\Problems\Values\ProblemHistoryView;
use App\Problems\Values\ProblemPicker;
use App\Problems\Values\ProblemView;
use App\Projects\Contracts\CurrentProject;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\Data\ProjectData;
use App\Projects\Enums\ProjectSelectionType;
use App\Settings\Contracts\SettingsResolver;
use App\Settings\CoreSettings;
use App\Support\ActorReference;
use App\Values\DriverFamily;
use App\Values\InboxMemberAuthority;
use App\Values\ProfileBase;
use App\Web\Data\AppContextData;
use App\Web\Data\InstallationData;
use App\Web\Data\ViewerData;
use App\Web\Enums\ViewerType;
use App\Web\Values\LiveListeners;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * The app context of one request, by who views it: a guest sees the installation's name and version, the owner its
 * faults, the driver looks, the navigation and the projects, and an inbox member the driver looks and the navigation.
 */
final readonly class AppContext
{
    private const string COUNTS_GROUP = 'navigation-counts';

    public function __construct(
        private SettingsResolver $settings,
        private CoreSettings $core,
        private CurrentUserResolver $users,
        private CurrentActor $actors,
        private NavigationRecords $navigation,
        private SharePolicy $sharing,
        private InstalledVersion $version,
        private InstallationFaults $installationFaults,
        private HostLinkAlarms $hostLinkAlarms,
        private DriverCatalogue $drivers,
        private ProjectDirectory $projects,
        private CurrentProject $selection,
        private AppContextFreshness $freshness,
        private StartAccounts $starts,
        private ProblemAccess $problemAccess,
        private ProblemConsoleRead $problems,
        private ProblemHelp $problemHelp,
    ) {}

    public function data(Request $request): AppContextData
    {
        $user = $this->users->currentUser();
        $type = $this->viewerType($user);
        // What rarely changes is sent with the first page and kept by the browser, sent again once a route changed it.
        $isStale = $this->freshness->isStale($request);
        // Each viewer keeps its own copy: a sign-in or a sign-out never shows the one kept for another.
        $viewerKey = $user->map(fn (CurrentUser $signedIn) => "{$type->value}.{$signedIn->id}")->getOrElse('guest');

        return AppContextData::from([
            'installation' => ContextLazy::once(
                fn () => $this->installation($type),
                $isStale,
                "installation.{$viewerKey}",
            ),
            'viewer' => ContextLazy::always(fn () => $this->viewer($user, $type)),
            'drivers' => ContextLazy::once(
                fn () => $type === ViewerType::Guest ? [] : $this->driverLooks(),
                $isStale,
                "drivers.{$viewerKey}",
            ),
            'startAccounts' => $user
                ->filter(fn () => $type === ViewerType::Owner)
                ->map(fn (CurrentUser $signedIn) => ContextLazy::onceLive(
                    fn () => $this->startAccounts(),
                    $isStale,
                    "startAccounts.{$viewerKey}",
                    LiveListeners::pageChanges($signedIn->id),
                ))
                ->getOrElse(Optional::create()),
            'refusalCode' => $this->refusalCodeOf($request),
            'navigation' => $user
                ->map(fn (CurrentUser $signedIn) => ContextLazy::live(
                    fn () => $this->navigation->tree($request),
                    LiveListeners::pageChanges($signedIn->id),
                ))
                ->getOrElse(Optional::create()),
            // An inbox member is shown no journal counts: it sees only the inboxes it is in.
            'navigationCounts' => $user
                ->filter(fn () => $type === ViewerType::Owner)
                ->map(fn (CurrentUser $signedIn) => ContextLazy::deferredLive(
                    fn () => $this->navigation->counts(),
                    self::COUNTS_GROUP,
                    LiveListeners::pageChanges($signedIn->id),
                ))
                ->getOrElse(Optional::create()),
            ...$this->projectChoice($type),
            ...$this->problemProps($request),
        ]);
    }

    /**
     * The owner's Problems props: the summary live with every page, the console, history, picker and changes only
     * when a partial reload asks; anyone else, an inbox member included, gets none, before any query is built.
     *
     * @return array<string, ContextLazy>
     */
    private function problemProps(Request $request): array
    {
        if (! $this->problemAccess->isOwner()) {
            return [];
        }

        $owner = $this->actors->actor();

        return [
            'problemSummary' => ContextLazy::live(
                fn () => $this->problems->summary($owner),
                LiveListeners::pageChanges($owner->actorId()),
            ),
            'problemConsole' => ContextLazy::optional(
                fn () => $this->problems->console($owner, ProblemView::fromRequest($request, $owner)),
            ),
            'problemHelp' => ContextLazy::optional(
                fn () => $this->problemHelp->page($owner, ProblemPicker::fromRequest($request, $owner)),
            ),
            'problemHistory' => ContextLazy::optional(
                fn () => $this->problems->history($owner, ProblemHistoryView::fromRequest($request, $owner)),
            ),
            'problemTransitions' => ContextLazy::optional(
                fn () => $this->problems->transitions($owner, ProblemCursor::fromRequest($request)),
            ),
        ];
    }

    /**
     * The projects the owner may choose and the one chosen, null for All projects; no one else chooses.
     *
     * @return array{projects?: list<ProjectData>, selectedProject?: string|null}
     */
    private function projectChoice(ViewerType $type): array
    {
        if ($type !== ViewerType::Owner) {
            return [];
        }

        $selection = $this->selection->selection();

        return [
            'projects' => $this->projects->listed(),
            'selectedProject' => $selection->type === ProjectSelectionType::Project ? $selection->projectId() : null,
        ];
    }

    /**
     * No one signed in is a guest; a signed-in user is an inbox member when its sign-in gave it the inbox-only
     * authority, and the owner otherwise.
     *
     * @param  Option<CurrentUser>  $user
     */
    private function viewerType(Option $user): ViewerType
    {
        return match (true) {
            $user->isEmpty() => ViewerType::Guest,
            $this->actors->hasActor() && $this->actors->authority() instanceof InboxMemberAuthority => ViewerType::InboxMember,
            default => ViewerType::Owner,
        };
    }

    /**
     * @param  Option<CurrentUser>  $user
     */
    private function viewer(Option $user, ViewerType $type): ViewerData
    {
        return ViewerData::from([
            'type' => $type,
            'id' => $user->map(fn (CurrentUser $signedIn) => $signedIn->id)->getOrElse(Optional::create()),
            'name' => $user->map(fn (CurrentUser $signedIn) => $signedIn->name)->getOrElse(Optional::create()),
            'canShare' => $user
                ->map(fn (CurrentUser $signedIn) => $this->sharing->mayManage(ActorReference::forUser($signedIn->id)))
                ->getOrElse(false),
        ]);
    }

    /**
     * How each registered driver family is shown.
     *
     * @return list<DriverLookData>
     */
    /**
     * For each driver family, the accounts a new main agent may start on, with the model it starts on by default: the
     * start picker chooses from them on its first paint.
     *
     * @return list<EligibleAccountsData>
     */
    private function startAccounts(): array
    {
        return array_map(
            fn (DriverFamily $family) => $this->starts->forProfileStart($family->key, ProfileBase::mainAgent()->key),
            $this->drivers->families(),
        );
    }

    /** @return list<DriverLookData> */
    private function driverLooks(): array
    {
        return array_map(
            fn (DriverFamily $family) => DriverLookData::fromDriverFamily($family),
            $this->drivers->families(),
        );
    }

    /**
     * What the installation could not heal is the owner's alone to see.
     */
    private function installation(ViewerType $type): InstallationData
    {
        return InstallationData::from([
            'name' => $this->settings->string($this->core->displayName),
            'version' => $this->version->label(),
            'faults' => $type === ViewerType::Owner
                ? [
                    ...$this->givenUpServices(),
                    ...$this->hostLinkAlarms->current(),
                ]
                : [],
        ]);
    }

    /**
     * Each installation service the updater gave up on, as the sentence the sidebar shows; it goes once the Problems
     * pill replaces the sidebar's lines.
     *
     * @return list<string>
     */
    private function givenUpServices(): array
    {
        return array_map(
            fn (InstallationService $service) => "The installation could not bring back {$service->name}: it "
                .match ($service->failure?->code) {
                    InstallationFaultCode::Missing => 'was never started',
                    InstallationFaultCode::Stopped => 'is stopped',
                    InstallationFaultCode::Unhealthy => 'is unhealthy',
                    InstallationFaultCode::FailedStep, null => "ended with exit code {$service->failure?->exitStatus}",
                }
                .". It stopped trying after {$service->failure?->attempts} tries; the updater's log has each try.",
            $this->installationFaults->read(CarbonImmutable::now())->givenUp(),
        );
    }

    /**
     * The stable code of the refusal the last form was answered with, when it was refused.
     */
    private function refusalCodeOf(Request $request): string|Optional
    {
        $code = $request->session()->get(CommandRefusal::CODE_FLASH_KEY);

        if (is_string($code)) {
            return $code;
        }

        return Optional::create();
    }
}

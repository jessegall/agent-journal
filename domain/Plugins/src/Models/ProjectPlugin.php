<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Plugins\Data\ProjectPluginAccessData;
use Domain\Plugins\Data\ReleaseComparisonData;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\DashboardDescription;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\PluginVersion;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\CheckTrigger;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\RunSchedule;
use Domain\Plugins\Events\ProjectPluginReviewSet;
use Domain\Plugins\Events\ProjectPluginSwitched;
use Domain\Plugins\Events\ProjectPluginUpdated;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\ProjectPluginRelationApi;
use Domain\Plugins\Models\Concerns\WorksInFolder;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\States\PluginCheckState;
use Domain\Plugins\Support\OwnerOnly;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A plugin chosen for one project: the folder it works in, the release, whether it is on, the revision of its grant
 * and its settings. Reading the release gives no say over it.
 *
 * @property string $id
 * @property string $plugin_id
 * @property string $release_id
 * @property string $project_id
 * @property ClearableOption<string> $checkout_id
 * @property ProjectPluginState $state
 * @property int $grant_revision
 * @property array<string, mixed> $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property list<string> $permissions
 * @property bool $managers_may_update
 * @property ClearableOption<string> $previous_release_id
 * @property array<string, mixed> $previous_settings
 * @property list<string> $previous_permissions
 * @property list<string> $eligible_paths
 * @property CheckRuns $check_runs
 * @property RunSchedule $whole_runs
 * @property ClearableOption<ReviewConsentData> $review_consent
 * @property list<string> $left_out_paths
 * @property ClearableOption<string> $folders_set_at
 * @property-read PluginDashboard|null $dashboard
 * @property-read PluginFileList|null $fileList
 * @property-read PluginRelease|null $previousRelease
 * @property-read PluginRelease $release
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forPlugin(string $pluginId)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> forWorkingFolder(\Domain\Plugins\Dto\WorkingFolder $workingFolder)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onUnderGrant(string $pluginId, string $projectId, int $revision)
 * @method static \App\Engine\Domains\ModelQuery<static> onWithoutRelease(string $releaseId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> switchedOn()
 * @method static \App\Engine\Domains\ModelQuery<static> withFolderSearchDue(\Carbon\CarbonImmutable $lastTry)
 * @method static \App\Engine\Domains\ModelQuery<static> withGrant(int $revision)
 * @method static \App\Engine\Domains\ModelQuery<static> withWholeRunDue(\Carbon\CarbonImmutable $time)
 *
 * @mixin \Eloquent
 */
#[Table('project_plugins')]
final class ProjectPlugin extends ChildModel
{
    use ProjectPluginRelationApi;
    use WorksInFolder;

    protected $attributes = [
        'checkout_id' => Option::NONE,
        'state' => ProjectPluginState::Off,
        'grant_revision' => 0,
        'managers_may_update' => false,
        'previous_settings' => '{}',
        'previous_permissions' => '[]',
        'eligible_paths' => '[]',
        'left_out_paths' => '[]',
        'check_runs' => CheckRuns::Manual,
        'whole_runs' => RunSchedule::Weekly,
    ];

    /**
     * When the whole project is checked, who allowed reviews and when its folders were set are for the plugin alone.
     *
     * @var list<string>
     */
    protected $hidden = ['whole_runs', 'review_consent', 'folders_set_at'];

    /**
     * @column eligible_paths list<string>
     * @column left_out_paths list<string>
     * @column settings array<string, mixed>
     * @column permissions list<string>
     * @column previous_settings array<string, mixed>
     * @column previous_permissions list<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'state' => ProjectPluginState::class,
            'checkout_id' => ClearableOption::class,
            'grant_revision' => 'integer',
            'settings' => 'array',
            'permissions' => 'array',
            'managers_may_update' => 'boolean',
            'previous_release_id' => ClearableOption::class,
            'previous_settings' => 'array',
            'previous_permissions' => 'array',
            'eligible_paths' => 'array',
            'left_out_paths' => 'array',
            'folders_set_at' => ClearableOption::class,
            'check_runs' => CheckRuns::class,
            'whole_runs' => RunSchedule::class,
            'review_consent' => ClearableOption::asCast(ReviewConsentData::class),
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new choice of the plugin for the project, off, not saved until it is switched.
     */
    public static function chosenFor(Plugin $plugin, string $projectId): self
    {
        $choice = new self();

        $choice->plugin_id = $plugin->id;
        $choice->project_id = $projectId;
        $choice->settings = [];
        $choice->permissions = [];

        return $choice;
    }

    // ----------[ Mutations ]----------

    /**
     * Switches it on with the release in the folder, a new revision of the grant.
     */
    public function switchOn(PluginRelease $release, WorkingFolder $workingFolder, int $seenRevision): void
    {
        $this->assertRevision($seenRevision);
        $this->assertNotOlder($release);

        $this->release_id = $release->id;
        $this->checkout_id = $workingFolder->checkoutId;
        $this->permissions = $release->capabilities;
        $this->state = ProjectPluginState::On;
        $this->grant_revision = $seenRevision + 1;

        $this->save();

        $this->raise(
            new ProjectPluginSwitched($this->plugin_id, $this->project_id, $this->state, $this->grant_revision),
        );
    }

    /**
     * Switches it off, a new revision of the grant.
     */
    public function switchOff(int $seenRevision): void
    {
        $this->assertRevision($seenRevision);

        $this->state = ProjectPluginState::Off;
        $this->grant_revision = $seenRevision + 1;

        $this->save();

        $event = new ProjectPluginSwitched(
            $this->plugin_id,
            $this->project_id,
            $this->state,
            $this->grant_revision,
            $this->checkingActorIds(),
        );

        $this->raise($event);
    }

    /**
     * Moves the project to the reviewed release of the same plugin, keeping its settings, and keeps the release,
     * settings and permissions it used to restore them; refused unless the release is approved, its digest is the one
     * reviewed, the grant revision is the one seen and the settings fit.
     */
    public function updateTo(PluginRelease $release, UpdateProjectPluginData $data): void
    {
        $this->assertRevision($data->seenRevision);
        $this->assertUsable($release);
        $this->assertNotOlder($release);

        $release->assertDigest($data->reviewedDigest);

        $this->assertMovesTo($release);

        $this->previous_release_id = $this->release_id;
        $this->previous_settings = $this->settings;
        $this->previous_permissions = $this->permissions;
        $this->release_id = $release->id;
        $this->permissions = $release->capabilities;
        $this->grant_revision = $data->seenRevision + 1;

        $this->save();

        $this->raiseUpdated();
    }

    /**
     * Moves the project back to the release, settings and permissions it used before its last update, and keeps no
     * earlier one; refused when there is none, the owner revoked that release meanwhile, or the settings no longer fit.
     */
    public function restorePrevious(RestoreProjectPluginData $data): void
    {
        $this->assertRevision($data->seenRevision);

        $previous = $this->assertPreviousRelease();

        $this->assertUsable($previous);

        $previous->assertAccepts($this->previous_settings);

        $this->release_id = $previous->id;
        $this->settings = $this->previous_settings;
        $this->permissions = $this->previous_permissions;

        $this->previous_release_id->clear();

        $this->previous_settings = [];
        $this->previous_permissions = [];
        $this->grant_revision = $data->seenRevision + 1;

        $this->save();

        $this->raiseUpdated();
    }

    /**
     * Sets the values of the settings the release declares, the folders that are checked and left out and when the checks
     * run, a new revision of the grant; refused for a value the release does not declare or accept, or a folder outside
     * the project. A folder only ever narrows what the release's checks read.
     */
    public function changeSettings(UpdateProjectPluginSettingsData $data): void
    {
        $this->assertRevision($data->seenRevision);

        $this->release->assertAccepts($data->settings);

        $this->setFolders(new ProjectFolders($data->eligiblePaths, $data->leftOutPaths));

        $this->settings = $data->settings;
        $this->check_runs = $data->checkRuns;
        $this->whole_runs = $data->wholeRuns;
        $this->grant_revision = $data->seenRevision + 1;

        $this->save();

        $this->raiseUpdated();
    }

    /**
     * Sets the folders the plugin found by itself, unless somebody set them before; whether it did.
     */
    public function fillFolders(ProjectFolders $found): bool
    {
        if ($found->isEmpty() || $this->folders_set_at->isDefined()) {
            return false;
        }

        $this->replaceFolders($found);

        return true;
    }

    /**
     * Sets the folders the plugin found, over those that were set before.
     */
    public function replaceFolders(ProjectFolders $found): void
    {
        $this->setFolders($found);
        $this->save();

        $this->raiseUpdated();
    }

    /**
     * Has the plugin look for the folders of the project, in a run that waits in the line.
     */
    public function searchFolders(): PluginCheckRun
    {
        return PluginCheckRun::createFor($this, $this->root->actor_id, RunReach::Folders, CheckTrigger::Schedule);
    }

    /**
     * Has the plugin look for them anew for a user, whose answer goes over the folders there are; the search that is under
     * way when there is one.
     */
    public function searchFoldersFor(Actor $actor): PluginCheckRun
    {
        $started = $this->root->checkRuns()->forProject($this->project_id)->forFolderSearch()->notEnded()->option();

        return $started->getOrCall(
            fn (): PluginCheckRun => PluginCheckRun::createFor($this, $actor->actorId(), RunReach::Folders),
        );
    }

    /**
     * Keeps the names of the files a check read, by which its folders are counted.
     *
     * @param  list<string>  $paths
     */
    public function keepFiles(array $paths): void
    {
        foreach ($this->fileList()->option() as $list) {
            $list->keep($paths);

            return;
        }

        PluginFileList::createFor($this, $paths);
    }

    /**
     * Sets whether the project's owner may apply a reviewed update within the permissions it holds, a new revision of
     * the grant.
     */
    public function changeAccess(ProjectPluginAccessData $data): void
    {
        $this->assertRevision($data->seenRevision);

        $this->managers_may_update = $data->managersMayUpdate;
        $this->grant_revision = $data->seenRevision + 1;

        $this->save();

        $this->raiseUpdated();
    }

    /**
     * Keeps what an owner approved for the reviews of its checks. It is no part of what the plugin may do, so the grant
     * stays the revision it is; refused when that is not the one the owner saw.
     */
    public function allowReviews(ReviewConsentData $consent): void
    {
        $this->assertRevision($consent->grantRevision);

        $this->review_consent = new Some($consent);

        $this->saveReviews();
    }

    /**
     * Takes back that its checks may be reviewed; refused for anyone but an owner of the journal.
     */
    public function refuseReviews(Actor $actor, int $seenRevision): void
    {
        OwnerOnly::assert($actor);

        $this->assertRevision($seenRevision);

        $this->review_consent->clear();

        $this->saveReviews();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Plugin, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Plugin::class, 'plugin_id');
    }

    /**
     * The release chosen for the project, of the same plugin.
     *
     * @return BelongsTo<PluginRelease, $this>
     */
    public function release(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'release_id');
    }

    /**
     * The dashboard of the plugin for this project; none before the first was requested.
     *
     * @return HasOne<PluginDashboard, $this>
     */
    public function dashboard(): HasOne
    {
        return $this->hasOne(PluginDashboard::class, 'project_plugin_id');
    }

    /**
     * The names of the files the plugin last read in this project; none before the first check.
     *
     * @return HasOne<PluginFileList, $this>
     */
    public function fileList(): HasOne
    {
        return $this->hasOne(PluginFileList::class, 'project_plugin_id');
    }

    /**
     * The release the project used before its last update, to restore; none while there is none.
     *
     * @return BelongsTo<PluginRelease, $this>
     */
    public function previousRelease(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'previous_release_id');
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the project uses the plugin now.
     */
    public function isOn(): bool
    {
        return $this->state->is(ProjectPluginState::On);
    }

    /**
     * Whether the project's release adds a tool that runs as a check.
     */
    public function hasProcessTool(): bool
    {
        return array_any(
            $this->tools(),
            static fn (PluginToolDescription $tool): bool => $tool->runs->is(PluginToolRun::Process),
        );
    }

    /**
     * Whether the plugin is on for the project and its release shows a dashboard.
     */
    public function hasDashboard(): bool
    {
        return $this->isOn() && PluginManifest::of($this->release->manifest)->dashboard->isDefined();
    }

    /**
     * Whether nobody set the folders of the project yet, and the plugin can look for them.
     */
    public function needsFolderSearch(): bool
    {
        return $this->folders_set_at->isEmpty() && $this->canSearchFolders();
    }

    /**
     * Whether the plugin can look for the folders of a project.
     */
    public function canSearchFolders(): bool
    {
        return PluginManifest::of($this->release->manifest)->folderSearch()->isDefined();
    }

    /**
     * Whether the plugin looks for the folders of the project now.
     */
    public function isSearchingFolders(): bool
    {
        return $this->root->checkRuns()->forProject($this->project_id)->forFolderSearch()->notEnded()->exists();
    }

    /**
     * Whether a new dashboard has to be made now: its plugin wants one after so many minutes, or a worker stopped.
     */
    public function isDashboardDue(CarbonImmutable $now): bool
    {
        if ($this->dashboard?->isLeftBehind($now) === true) {
            return true;
        }

        $lastTry = Option::fromValue($this->dashboard)
            ->flatMap(static fn (PluginDashboard $dashboard): Option => $dashboard->lastTriedAt());

        return PluginManifest::of($this->release->manifest)->dashboard
            ->flatMap(static fn (DashboardDescription $dashboard): Option => $dashboard->everyMinutes)
            ->filter(self::isOlderThan(?, $now, $lastTry))
            ->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Why the last search for the folders ended without them; none when it found them, still runs, or somebody set the
     * folders since.
     *
     * @return Option<string>
     */
    public function folderSearchFailure(): Option
    {
        return $this->root->checkRuns()
            ->forProject($this->project_id)
            ->forFolderSearch()
            ->newestFirst()
            ->option()
            ->filter(fn (PluginCheckRun $run): bool => $run->state->is(CheckRunState::Failed)
                && ! $this->hasFoldersSetAfter($run->created_at))
            ->flatMap(static fn (PluginCheckRun $run): Option => Option::fromValue($run->reason));
    }

    /**
     * The tools the project's release adds for its agents.
     *
     * @return list<PluginToolDescription>
     */
    public function tools(): array
    {
        return PluginManifest::of($this->release->manifest)->tools;
    }

    /**
     * The tool of the project's release with this id; none while the plugin is off.
     *
     * @param  string  $id
     * @return Option<PluginToolDescription>
     */
    public function toolWith(string $id): Option
    {
        $tools = $this->isOn() ? $this->tools() : [];

        return Option::fromValue(
            array_find($tools, static fn (PluginToolDescription $tool): bool => $tool->id === $id),
        );
    }

    /**
     * What an owner approved for the reviews of its checks; none while the plugin is off, and none once its grant is
     * another revision than the owner saw.
     *
     * @return Option<ReviewConsentData>
     */
    public function reviewConsent(): Option
    {
        return $this->review_consent->filter(
            fn (ReviewConsentData $consent): bool => $this->isOn() && $consent->grantRevision === $this->grant_revision,
        );
    }

    /**
     * The files a check reads in this project: those of the check in the folders of the project.
     */
    public function withinFolders(FilesToCheck $files): FilesToCheck
    {
        return $files->within($this->folders());
    }

    /**
     * The folders that are checked and left out.
     */
    public function folders(): ProjectFolders
    {
        return new ProjectFolders($this->eligible_paths, $this->left_out_paths);
    }

    /**
     * What changes when the project moves from its release to the candidate.
     */
    public function comparisonWith(PluginRelease $candidate): ReleaseComparisonData
    {
        $permissions = array_values(array_filter($this->permissions, is_string(...)));

        return ReleaseComparisonData::of($this->release, $candidate, $permissions, $this->settings);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectPluginResource
    {
        return ProjectPluginResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a release the owner has not approved, or has revoked.
     */
    private function assertUsable(PluginRelease $release): void
    {
        if (! $release->isUsable()) {
            throw PluginRefused::notApproved($release->version);
        }
    }

    /**
     * Refuses a switch made on another revision of the grant than the project's now.
     */
    private function assertRevision(int $seenRevision): void
    {
        if ($this->grant_revision !== $seenRevision) {
            throw PluginRefused::grantMoved($this->grant_revision);
        }
    }

    /**
     * Refuses a release older than the one the project uses; only restoring goes back.
     */
    private function assertNotOlder(PluginRelease $release): void
    {
        if ($this->isOn() && PluginVersion::compareTexts($release->version, $this->release->version) < 0) {
            throw PluginRefused::older($release->version, $this->release->version);
        }
    }

    /**
     * Asserts that the release is another than the project's, and takes the settings the project has.
     */
    private function assertMovesTo(PluginRelease $release): void
    {
        if ($release->is($this->release)) {
            throw PluginRefused::sameRelease($release->version);
        }

        $comparison = $this->comparisonWith($release);

        if (! $comparison->isCompatible) {
            throw PluginRefused::incompatible($comparison->misfitSettings);
        }
    }

    /**
     * Asserts that every folder stays inside the project.
     */
    private static function assertInProject(ProjectFolders $folders): void
    {
        if (! $folders->areInProject()) {
            throw PluginRefused::invalidPaths();
        }
    }

    /**
     * The release used before the last update; refused when none is kept.
     */
    private function assertPreviousRelease(): PluginRelease
    {
        return $this->previousRelease()->option()->getOrCall(
            static fn (): never => throw PluginRefused::nothingToRestore(),
        );
    }

    // ----------[ Internals ]----------

    /**
     * Whether the folders were set after the time.
     */
    private function hasFoldersSetAfter(CarbonInterface $time): bool
    {
        return $this->folders_set_at
            ->filter(static fn (string $setAt): bool => CarbonImmutable::parse($setAt)->isAfter($time))
            ->isDefined();
    }

    /**
     * Takes the folders over, with the time they were set; refused for one outside the project. Folders that are both empty
     * count as not set, so the plugin looks for them again.
     */
    private function setFolders(ProjectFolders $folders): void
    {
        self::assertInProject($folders);

        $this->eligible_paths = $folders->checked;
        $this->left_out_paths = $folders->leftOut;

        if ($folders->isEmpty()) {
            $this->folders_set_at->clear();

            return;
        }

        $this->folders_set_at = now();
    }

    /**
     * Saves what was approved for its reviews and raises that it changed.
     */
    private function saveReviews(): void
    {
        $this->save();

        $this->raise(
            new ProjectPluginReviewSet($this->plugin_id, $this->project_id, $this->review_consent->isDefined()),
        );
    }

    /**
     * Raises that the project's choice changed, with its release and the new revision of its grant.
     */
    private function raiseUpdated(): void
    {
        $event = new ProjectPluginUpdated(
            $this->plugin_id,
            $this->project_id,
            $this->release_id,
            $this->grant_revision,
            $this->checkingActorIds(),
        );

        $this->raise($event);
    }

    /**
     * The actors waiting for one of this plugin's checks in this project.
     *
     * @return list<string>
     */
    private function checkingActorIds(): array
    {
        return app(KnownFrameReader::class)->holdersMatching(PluginCheckState::class, [[
            'pluginId' => $this->plugin_id,
            'projectId' => $this->project_id,
        ]]);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the choice of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Limits the query to the plugin's choices in every project.
     *
     * @param  Builder<self>  $query
     * @param  string  $pluginId
     */
    #[Scope]
    protected function forPlugin(Builder $query, string $pluginId): void
    {
        $query->where('plugin_id', $pluginId);
    }

    /**
     * Keeps the choices of projects their plugin is on for.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function switchedOn(Builder $query): void
    {
        $query->where('state', ProjectPluginState::On);
    }

    /**
     * Keeps the choices nobody set the folders of, and whose plugin did not look for them since the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $lastTry
     */
    #[Scope]
    protected function withFolderSearchDue(Builder $query, CarbonImmutable $lastTry): void
    {
        $query->whereNull('folders_set_at')->whereDoesntHave('root.checkRuns', static fn (Builder $runs): Builder => $runs
            ->forFolderSearch()
            ->whereColumn('plugin_check_runs.project_id', 'project_plugins.project_id')
            ->where('plugin_check_runs.created_at', '>', $lastTry));
    }

    /**
     * Keeps the choices whose check of the whole project had to start before the time: their days are over since the last
     * one that was queued, whatever came of it.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function withWholeRunDue(Builder $query, CarbonImmutable $time): void
    {
        $query->where(self::dueBySchedule(?, $time));
    }

    /**
     * Limits the runs to those of the whole project in the folder of the choice around them, queued after the time.
     *
     * @param  Builder<PluginCheckRun>  $runs
     * @param  CarbonImmutable  $time
     */
    private static function wholeRunsSince(Builder $runs, CarbonImmutable $time): void
    {
        $runs->forWholeProject()
            ->whereColumn('plugin_check_runs.project_id', 'project_plugins.project_id')
            ->whereRaw('plugin_check_runs.checkout_id is not distinct from project_plugins.checkout_id')
            ->where('plugin_check_runs.created_at', '>', $time);
    }

    /**
     * Keeps the choice of the plugin for the project while it is on under that revision of its grant.
     *
     * @param  Builder<self>  $query
     * @param  string  $pluginId
     * @param  string  $projectId
     * @param  int  $revision
     */
    #[Scope]
    protected function onUnderGrant(Builder $query, string $pluginId, string $projectId, int $revision): void
    {
        $query->forPlugin($pluginId)->forProject($projectId)
            ->withGrant($revision)
            ->switchedOn();
    }

    /**
     * Keeps the choices that are on with another release than the given one, with the release they have.
     *
     * @param  Builder<self>  $query
     * @param  string  $releaseId
     */
    #[Scope]
    protected function onWithoutRelease(Builder $query, string $releaseId): void
    {
        $query->with('release')->switchedOn()->whereNot('release_id', $releaseId);
    }

    /**
     * Keeps the choices with this revision of their grant.
     *
     * @param  Builder<self>  $query
     * @param  int  $revision
     */
    #[Scope]
    protected function withGrant(Builder $query, int $revision): void
    {
        $query->where('grant_revision', $revision);
    }

    /**
     * Whether the last try is that many minutes ago or longer, or there was none.
     *
     * @param  int  $minutes
     * @param  CarbonImmutable  $now
     * @param  Option<CarbonImmutable>  $lastTry
     * @return bool
     */
    private static function isOlderThan(int $minutes, CarbonImmutable $now, Option $lastTry = new None()): bool
    {
        return $lastTry
            ->map(static fn (CarbonImmutable $tried): bool => $tried <= $now->subMinutes($minutes))
            ->getOrElse(true);
    }

    /**
     * Narrows the choices to those whose schedule has had no whole run for its days.
     *
     * @param  Builder<self>  $choices
     * @param  CarbonImmutable  $time
     */
    private static function dueBySchedule(Builder $choices, CarbonImmutable $time): void
    {
        foreach (RunSchedule::cases() as $schedule) {
            foreach ($schedule->days() as $days) {
                $choices->orWhere(self::withoutRunSince(?, $schedule, $time->subDays($days)));
            }
        }
    }

    /**
     * Narrows the choices to those of the schedule without a whole run since the moment.
     *
     * @param  Builder<self>  $choice
     * @param  RunSchedule  $schedule
     * @param  CarbonImmutable  $since
     */
    private static function withoutRunSince(Builder $choice, RunSchedule $schedule, CarbonImmutable $since): void
    {
        $choice->where('whole_runs', $schedule)
            ->whereDoesntHave('root.checkRuns', self::wholeRunsSince(?, $since));
    }
}

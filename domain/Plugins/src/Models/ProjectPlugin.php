<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\States\Contracts\KnownFrameReader;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\ProjectPluginAccessData;
use Domain\Plugins\Data\ReleaseComparisonData;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\ReviewConsentData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Data\UpdateProjectPluginSettingsData;
use Domain\Plugins\Dto\DashboardDescription;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginSettingField;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\CheckRuns;
use Domain\Plugins\Enums\PluginToolRun;
use Domain\Plugins\Enums\ProjectPluginState;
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
 * @property array<array-key, mixed> $settings
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property array<array-key, mixed> $permissions
 * @property bool $managers_may_update
 * @property ClearableOption<string> $previous_release_id
 * @property array<array-key, mixed> $previous_settings
 * @property array<array-key, mixed> $previous_permissions
 * @property list<string> $eligible_paths
 * @property CheckRuns $check_runs
 * @property RunSchedule $whole_runs
 * @property ClearableOption<ReviewConsentData> $review_consent
 * @property-read PluginDashboard|null $dashboard
 * @property-read PluginRelease|null $previousRelease
 * @property-read PluginRelease $release
 * @property-read Plugin $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> forWorkingFolder(\Domain\Plugins\Dto\WorkingFolder $workingFolder)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> onUnderGrant(string $pluginId, string $projectId, int $revision)
 * @method static \App\Engine\Domains\ModelQuery<static> onWithoutRelease(string $releaseId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> switchedOn()
 * @method static \App\Engine\Domains\ModelQuery<static> withGrant(int $revision)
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
        'check_runs' => CheckRuns::Manual,
        'whole_runs' => RunSchedule::Weekly,
    ];

    /**
     * When the whole project is checked and who allowed reviews are for the settings of the plugin alone.
     *
     * @var list<string>
     */
    protected $hidden = ['whole_runs', 'review_consent'];

    /**
     * @column eligible_paths list<string>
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

        $previous = $this->previousRelease()->option()->getOrCall(
            static fn (): never => throw PluginRefused::nothingToRestore(),
        );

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
     * Sets the values of the settings the release declares, the file patterns the checks are narrowed to and when they
     * run, a new revision of the grant; refused for a value the release does not declare or accept, or a pattern that
     * leads outside the project. A pattern only ever narrows what the release's checks read.
     */
    public function changeSettings(UpdateProjectPluginSettingsData $data): void
    {
        $this->assertRevision($data->seenRevision);

        self::assertPathList($data->eligiblePaths);

        $this->release->assertAccepts($data->settings);

        $this->settings = $data->settings;
        $this->eligible_paths = $data->eligiblePaths;
        $this->check_runs = $data->checkRuns;
        $this->whole_runs = $data->wholeRuns;
        $this->grant_revision = $data->seenRevision + 1;

        $this->save();

        $this->raiseUpdated();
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
     * The release the project used before its last update, to restore; none while there is none.
     *
     * @return BelongsTo<PluginRelease, $this>
     */
    public function previousRelease(): BelongsTo
    {
        return $this->belongsTo(PluginRelease::class, 'previous_release_id');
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
        $query->forProject($projectId)
            ->where('plugin_id', $pluginId)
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
            ->filter(static fn (int $minutes): bool => $lastTry
                ->map(static fn (CarbonImmutable $tried): bool => $tried <= $now->subMinutes($minutes))
                ->getOrElse(true))
            ->isDefined();
    }

    /**
     * Whether the check of the whole project had to start before the time: its days are over since the last one that
     * was queued, whatever came of it.
     */
    public function isWholeRunDue(CarbonImmutable $time): bool
    {
        foreach ($this->whole_runs->days() as $days) {
            return ! $this->root->checkRuns()
                ->forWorkingFolder($this->workingFolder())
                ->forWholeProject()
                ->where('created_at', '>', $time->subDays($days))
                ->exists();
        }

        return false;
    }

    // ----------[ Getters ]----------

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
     * The files a check of a release with the manifest reads in this project: those of the check, within the paths the
     * project narrowed it to when it set any. An empty key stands for every check.
     */
    public function filesToCheck(PluginManifest $manifest, string $checkKey): FilesToCheck
    {
        $paths = array_values(array_filter($this->eligible_paths, is_string(...)));

        return $manifest->filesToCheck($checkKey)->narrowedTo($paths);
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
     * Asserts that every pattern stays inside the project.
     *
     * @param  list<string>  $paths
     */
    private static function assertPathList(array $paths): void
    {
        if (! PluginSettingField::isPathList($paths)) {
            throw PluginRefused::invalidPaths();
        }
    }

    // ----------[ Internals ]----------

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
        $values = [[
            'pluginId' => $this->plugin_id,
            'projectId' => $this->project_id,
        ]];

        return app(KnownFrameReader::class)->holdersMatching(PluginCheckState::class, $values);
    }
}

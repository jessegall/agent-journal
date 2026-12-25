<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\CheckRunState;
use Domain\Plugins\Enums\PluginStatus;
use Domain\Plugins\Enums\ProjectPluginState;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginRelationApi;
use Domain\Plugins\Resources\PluginResource;
use Domain\Plugins\Support\ReleaseStanding;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A plugin the journal knows: its stable key, where it comes from and who installed it. Its releases and the projects
 * it is switched on for are read through it.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $key
 * @property string $source
 * @property PluginStatus $status
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, PluginCheckRun> $checkRuns
 * @property-read int|null $check_runs_count
 * @property-read Collection<int, PluginDashboard> $dashboards
 * @property-read int|null $dashboards_count
 * @property-read Collection<int, FindingTask> $findingTasks
 * @property-read int|null $finding_tasks_count
 * @property-read PluginCheckRun|null $newestCheckRun
 * @property-read Collection<int, ProjectPlugin> $projectPlugins
 * @property-read int|null $project_plugins_count
 * @property-read Collection<int, PluginRelease> $releases
 * @property-read int|null $releases_count
 * @property-read Collection<int, PluginReview> $reviews
 * @property-read int|null $reviews_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> chosenIn(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> containingWords(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingWordsIn(list<string> $attributes, string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> inKeyOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> inUse()
 * @method static \App\Engine\Domains\ModelQuery<static> listed()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string ...$keys)
 * @method static \App\Engine\Domains\ModelQuery<static> namedFirst(string $words)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startingWith(string $encodedIds)
 * @method static \App\Engine\Domains\ModelQuery<static> unused()
 * @method static \App\Engine\Domains\ModelQuery<static> withReleaseToReview()
 * @method static \App\Engine\Domains\ModelQuery<static> withStanding()
 *
 * @mixin \Eloquent
 */
#[Table('plugins')]
final class Plugin extends RootModel
{
    use BelongsToOneActor;
    use MatchesWords;
    use PluginRelationApi;

    /**
     * The column a search finds a plugin by, beside the name its releases give it.
     */
    private const string WORDS_COLUMN = 'key';

    /**
     * The most stale checks of one project cancelled at once; a run beyond it still cannot end under the old grant.
     */
    private const int STALE_CHECKS_LIMIT = 100;

    protected $attributes = ['status' => PluginStatus::Installed];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['status' => PluginStatus::class];
    }

    // ----------[ Constructors ]----------

    /**
     * A plugin installed by the actor from the source, under its stable key.
     */
    public static function install(Actor $actor, string $key, string $source): self
    {
        $plugin = new self();

        $plugin->setActor($actor);

        $plugin->key = $key;
        $plugin->source = $source;

        $plugin->save();

        return $plugin;
    }

    // ----------[ Mutations ]----------

    /**
     * Switches the plugin off for the project; the grant revision the owner saw must still be the project's.
     */
    public function switchOffFor(string $projectId, int $seenRevision): void
    {
        foreach ($this->projectPlugins()->where('project_id', $projectId)->lockForUpdate()->get() as $choice) {
            $choice->switchOff($seenRevision);
        }
    }

    /**
     * Deletes what it keeps of a project that is gone: its choice, the checks that ran and the tasks made of findings.
     */
    public function forgetProject(string $projectId): void
    {
        $this->findingTasks()->where('project_id', $projectId)->delete();
        $this->checkRuns()->where('project_id', $projectId)->delete();
        $this->projectPlugins()->where('project_id', $projectId)->delete();
    }

    /**
     * Revokes the release and switches it off for every project that uses it, each a new revision of its grant.
     */
    public function revoke(PluginRelease $release): void
    {
        $release->revoke();

        $users = $this->projectPlugins()->where('release_id', $release->id)->lockForUpdate()->get();

        foreach ($users as $choice) {
            $choice->switchOff($choice->grant_revision);
        }
    }

    /**
     * Moves the project to the reviewed release and cancels its checks that run under the grant it had.
     */
    public function updateProject(ProjectPlugin $choice, PluginRelease $release, UpdateProjectPluginData $data): void
    {
        $choice->updateTo($release, $data);

        $this->cancelChecksBefore($choice);
    }

    /**
     * Moves the project back to the release it used before its last update and cancels its checks that run under the
     * grant it had.
     */
    public function restoreProject(ProjectPlugin $choice, RestoreProjectPluginData $data): void
    {
        $choice->restorePrevious($data);

        $this->cancelChecksBefore($choice);
    }

    // ----------[ Relations ]----------

    /**
     * The exact releases of the plugin.
     *
     * @return HasMany<PluginRelease, $this>
     */
    public function releases(): HasMany
    {
        return $this->hasMany(PluginRelease::class, 'plugin_id');
    }

    /**
     * The projects the plugin is chosen for.
     *
     * @return HasMany<ProjectPlugin, $this>
     */
    public function projectPlugins(): HasMany
    {
        return $this->hasMany(ProjectPlugin::class, 'plugin_id');
    }

    /**
     * The manual check runs of the plugin.
     *
     * @return HasMany<PluginCheckRun, $this>
     */
    public function checkRuns(): HasMany
    {
        return $this->hasMany(PluginCheckRun::class, 'plugin_id');
    }

    /**
     * The tasks that were made of findings of its checks.
     *
     * @return HasMany<FindingTask, $this>
     */
    public function findingTasks(): HasMany
    {
        return $this->hasMany(FindingTask::class, 'plugin_id');
    }

    /**
     * Its dashboards, one for each project that has one.
     *
     * @return HasMany<PluginDashboard, $this>
     */
    public function dashboards(): HasMany
    {
        return $this->hasMany(PluginDashboard::class, 'plugin_id');
    }

    /**
     * The reviews of its checks by an agent.
     *
     * @return HasMany<PluginReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(PluginReview::class, 'plugin_id');
    }

    /**
     * The check run that was started last.
     *
     * @return HasOne<PluginCheckRun, $this>
     */
    public function newestCheckRun(): HasOne
    {
        return $this->hasOne(PluginCheckRun::class, 'plugin_id')->latestOfMany();
    }

    // ----------[ Getters ]----------

    /**
     * Stages the exact copy of a package from the source as a release, not approved; the same copy staged again is
     * the same release, another copy under a version that is there already is refused.
     */
    public function stage(StagePluginReleaseData $source, PluginManifest $manifest, string $digest): PluginRelease
    {
        $known = $this->releases()->where('version', $manifest->version)->first();

        if ($known !== null) {
            $known->assertDigest($digest);

            return $known;
        }

        return PluginRelease::stagedFor($this, $source, $manifest, $digest);
    }

    /**
     * Switches the plugin on for one project with an approved release of its own, in a folder of that project; the
     * grant revision the owner saw must still be the project's.
     */
    public function switchOnFor(
        PluginRelease $release,
        WorkingFolder $workingFolder,
        int $seenRevision,
    ): ProjectPlugin {
        $release->assertApproved();

        $choice = $this->projectPlugins()->forProject($workingFolder->projectId)->lockForUpdate()->first()
            ?? ProjectPlugin::chosenFor($this, $workingFolder->projectId);

        $choice->switchOn($release, $workingFolder, $seenRevision);

        return $choice;
    }

    /**
     * Schedules one check of the release the project uses, for the actor's edits in its checkout, and cancels the run
     * of that check the actor's earlier edits started; refused when the plugin is no longer on there with the grant
     * the check was planned on, or its release has no such check.
     */
    public function scheduleCheck(ScheduleAdvisoryCheckData $data, Actor $actor): PluginCheckRun
    {
        $choice = $this->projectPlugins()
            ->forWorkingFolder($data->workingFolder())
            ->where('state', ProjectPluginState::On)
            ->where('grant_revision', $data->grantRevision)
            ->with('release')
            ->option()
            ->getOrCall(static fn (): never => throw PluginRefused::grantMoved($data->grantRevision));

        $choice->release->assertDeclares($data->checkKey);

        $unfinishedRuns = $this->checkRuns()
            ->forWorkingFolder($data->workingFolder())
            ->where('check_key', $data->checkKey)
            ->where('actor_id', $actor->actorId())
            ->whereIn('state', [CheckRunState::Queued, CheckRunState::Running])
            ->limit(self::STALE_CHECKS_LIMIT)
            ->get();

        foreach ($unfinishedRuns as $run) {
            $run->cancel();
        }

        return PluginCheckRun::scheduledFor($choice, $data, $actor->actorId());
    }

    /**
     * The name its release that counts now gives it, as plain text.
     */
    public function displayName(): string
    {
        return PluginManifest::nameIn(ReleaseStanding::of($this)->current()->manifest);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): PluginResource
    {
        return PluginResource::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * Cancels the project's queued and running checks started under an older revision of its grant, so their findings
     * never arrive.
     */
    private function cancelChecksBefore(ProjectPlugin $choice): void
    {
        $stale = $this->checkRuns()
            ->where('project_id', $choice->project_id)
            ->whereIn('state', [CheckRunState::Queued, CheckRunState::Running])
            ->where('grant_revision', '<', $choice->grant_revision)
            ->limit(self::STALE_CHECKS_LIMIT)
            ->get();

        foreach ($stale as $run) {
            $run->cancel();
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the plugins with a release, with what shows where each stands.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStanding(Builder $query): void
    {
        $query->with(['releases', 'projectPlugins'])->whereHas('releases');
    }

    /**
     * Orders the plugins by their key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inKeyOrder(Builder $query): void
    {
        $query->orderBy('key');
    }

    /**
     * Keeps the plugins with a release, by their key, with all the list shows of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->withStanding()->with('newestCheckRun')->orderBy('key');
    }

    /**
     * Puts the plugins with the ids, a JSON list, before the others.
     *
     * @param  Builder<self>  $query
     * @param  string  $encodedIds
     */
    #[Scope]
    protected function startingWith(Builder $query, string $encodedIds): void
    {
        $query->orderByRaw('(plugins.id in (select jsonb_array_elements_text(?::jsonb))) desc', [$encodedIds]);
    }

    /**
     * Keeps the plugins of which the key, or the name a release gives it, holds the words.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     */
    #[Scope]
    protected function containingWords(Builder $query, string $words): void
    {
        $query->holdingWordsIn([self::WORDS_COLUMN, 'releases.manifest->name'], $words);
    }

    /**
     * Keeps the plugins that are on for a project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inUse(Builder $query): void
    {
        $query->whereHas('projectPlugins', static fn (Builder $choices): Builder => $choices->switchedOn());
    }

    /**
     * The plugins the project has a choice for, on or off.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function chosenIn(Builder $query, string $projectId): void
    {
        $query->whereHas(
            'projectPlugins',
            static fn (Builder $choices): Builder => $choices->forProject($projectId),
        );
    }

    /**
     * Keeps the plugins that are on for no project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unused(Builder $query): void
    {
        $query->whereDoesntHave('projectPlugins', static fn (Builder $choices): Builder => $choices->switchedOn());
    }

    /**
     * Keeps the plugins with a release that waits for its review, with their releases, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withReleaseToReview(Builder $query): void
    {
        $query
            ->with(['releases' => static fn (HasMany $releases): HasMany => $releases->latest('id')])
            ->whereHas('releases', static fn (Builder $releases): Builder => $releases
                ->whereNull('approved_at')
                ->whereNull('revoked_at'));
    }

    /**
     * Keeps the plugins with one of the keys, with their releases.
     *
     * @param  Builder<self>  $query
     * @param  string  ...$keys
     */
    #[Scope]
    protected function named(Builder $query, string ...$keys): void
    {
        $query->with('releases')->whereIn('key', $keys);
    }
}

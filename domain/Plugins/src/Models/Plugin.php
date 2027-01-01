<?php

declare(strict_types=1);

namespace Domain\Plugins\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Concerns\MatchesWords;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Exceptions\RecordMissing;
use Carbon\CarbonImmutable;
use Domain\Plugins\Data\PluginUpdateCheck;
use Domain\Plugins\Data\RestoreProjectPluginData;
use Domain\Plugins\Data\ScheduleAdvisoryCheckData;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Dto\PluginUpdate;
use Domain\Plugins\Dto\PluginVersion;
use Domain\Plugins\Dto\StagedPackage;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\PluginSourceType;
use Domain\Plugins\Enums\PluginUpdateStatus;
use Domain\Plugins\Events\PluginDeleted;
use Domain\Plugins\Events\PluginUpdateCheckChanged;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Concerns\Api\PluginRelationApi;
use Domain\Plugins\Resources\PluginResource;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\ReleaseStanding;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * A plugin the journal knows: its stable key, where it comes from and who installed it. Its releases and the projects
 * it is switched on for are read through it.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $key
 * @property string $source
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<PluginUpdateCheck> $update_check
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
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> holdingTerms(list<string> $attributes, \App\Engine\Search\Dto\SearchTerms $terms)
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
     * When it last looked for an update is read as a fact of its own.
     *
     * @var list<string>
     */
    protected $hidden = ['update_check'];

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return ['update_check' => ClearableOption::asCast(PluginUpdateCheck::class)];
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
     * Starts one update check and returns its key, or none while a check is queued or running.
     *
     * @param  Actor  $actor
     * @return Option<string>
     */
    public function beginUpdateCheck(Actor $actor): Option
    {
        OwnerOnly::assert($actor);

        $checking = new Some(PluginUpdateStatus::Checking);

        if ($this->updateSource()->isEmpty() || $this->updateStatus()->isSameAs($checking)) {
            return new None();
        }

        $key = (string) Str::ulid();

        $this->keepUpdateCheck($key, PluginUpdateStatus::Checking);

        return new Some($key);
    }

    /**
     * Records the result only while it belongs to the current check.
     */
    public function finishUpdateCheck(string $key, PluginUpdateStatus $status): void
    {
        if ($this->isCheckingUpdate($key)) {
            $this->keepUpdateCheck($key, $status);
        }
    }

    /**
     * Switches the plugin off for the project and cancels its checks; the grant revision the owner saw must still be the
     * project's. Refused for a project that never had it.
     */
    public function switchOffFor(string $projectId, int $seenRevision): void
    {
        $choices = $this->projectPlugins()->forProject($projectId)->get();

        throw_if($choices->isEmpty(), RecordMissing::of(ProjectPlugin::class));

        foreach ($choices as $choice) {
            $choice->switchOff($seenRevision);

            $this->cancelChecksBefore($choice);
        }
    }

    /**
     * Deletes what it keeps of a project that is gone: its choice, the checks that ran and the tasks made of findings.
     */
    public function forgetProject(string $projectId): void
    {
        $this->findingTasks()->forProject($projectId)->delete();
        $this->checkRuns()->forProject($projectId)->delete();
        $this->projectPlugins()->forProject($projectId)->delete();
    }

    /**
     * Ends checks and dashboard actions before deleting the plugin.
     */
    public function remove(Actor $actor): void
    {
        OwnerOnly::assert($actor);

        foreach ($this->checkRuns()->cancellable()->cursor() as $run) {
            $run->cancel();
        }

        foreach ($this->dashboards()->cursor() as $dashboard) {
            $dashboard->releaseButton($actor);
        }

        foreach ($this->reviews()->running()->cursor() as $review) {
            $review->cancel();
        }

        $this->delete();

        $this->raise(new PluginDeleted($this->id));
    }

    /**
     * Revokes the release and switches it off for every project that uses it, each a new revision of its grant, and
     * cancels the checks that run under the one before.
     */
    public function revoke(PluginRelease $release): void
    {
        $release->revoke();

        $users = $this->projectPlugins()->where('release_id', $release->id)->get();

        foreach ($users as $choice) {
            $choice->switchOff($choice->grant_revision);

            $this->cancelChecksBefore($choice);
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

    // ----------[ Predicates ]----------

    /**
     * Whether an owner chose the source before: what is on this machine, and the address of a plugin that is there.
     */
    public static function isKnownSource(StagePluginReleaseData $source): bool
    {
        return $source->source->isNot(PluginSourceType::Git)
            || self::query()->where('source', $source->origin())->exists();
    }

    /**
     * Whether the release now in use permits discovery of other pre-releases.
     */
    public function allowsUpdatePreReleases(): bool
    {
        $this->loadMissing(['releases', 'projectPlugins']);

        $current = ReleaseStanding::of($this)->current();
        $version = PluginVersion::read($current->version);

        $preRelease = $version->filter(static fn (PluginVersion $item): bool => $item->isPreRelease());

        return $current->isUsable() && $preRelease->isDefined();
    }

    /**
     * Whether the supplied version is newer than every recorded semantic version.
     */
    public function hasOlderReleasesThan(PluginVersion $version): bool
    {
        foreach ($this->releases()->cursor() as $release) {
            foreach (PluginVersion::read($release->version) as $recorded) {
                if ($version->compare($recorded) <= 0) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Whether the key still names this plugin's running check.
     */
    public function isCheckingUpdate(string $key): bool
    {
        $time = CarbonImmutable::now();

        return $this->update_check
            ->filter(static fn (PluginUpdateCheck $check): bool => $check->key === $key)
            ->map(static fn (PluginUpdateCheck $check): PluginUpdateStatus => $check->statusAt($time))
            ->isSameAs(new Some(PluginUpdateStatus::Checking));
    }

    // ----------[ Getters ]----------

    /**
     * Its key and version for each of its releases that can be used.
     *
     * @return Support\Collection<int, non-falsy-string>
     */
    public function usableReleaseKeys(): Support\Collection
    {
        return $this->releases->toBase()
            ->filter(static fn (PluginRelease $release): bool => $release->isUsable())
            ->map(fn (PluginRelease $release): string => "{$this->key} {$release->version}");
    }

    /**
     * The loaded project choices that use the plugin.
     *
     * @return Collection<int, ProjectPlugin>
     */
    public function switchedOnProjects(): Collection
    {
        return $this->projectPlugins->filter(static fn (ProjectPlugin $choice): bool => $choice->isOn());
    }

    /**
     * The plugin as the project uses it now; none while it is off there.
     *
     * @param  string  $projectId
     * @return Option<ProjectPlugin>
     */
    public function findUseIn(string $projectId): Option
    {
        return $this->projectPlugins()->forProject($projectId)->switchedOn()->option();
    }

    /**
     * Where this plugin was originally added from, when that source can offer newer releases.
     *
     * @return Option<StagePluginReleaseData>
     */
    public function updateSource(): Option
    {
        $parts = explode(':', $this->source, 2);
        $type = PluginSourceType::tryFrom($parts[0]);

        if ($type === null || $type->is(PluginSourceType::Folder) || count($parts) !== 2 || strlen($parts[1]) === 0) {
            return new None();
        }

        return new Some(StagePluginReleaseData::new($type, $parts[1]));
    }

    /**
     * The last check's status, treating an abandoned check as refused after an hour.
     *
     * @return Option<PluginUpdateStatus>
     */
    public function updateStatus(): Option
    {
        $time = CarbonImmutable::now();

        return $this->update_check
            ->map(static fn (PluginUpdateCheck $check): PluginUpdateStatus => $check->statusAt($time));
    }

    /**
     * When the latest check state was written.
     *
     * @return Option<CarbonImmutable>
     */
    public function updateCheckedAt(): Option
    {
        return $this->update_check->map(static fn (PluginUpdateCheck $check): CarbonImmutable => $check->at);
    }

    /**
     * Stages the exact copy of a package from the source as a release, not approved; the same copy staged again is
     * the same release, another copy under a version that is there already is refused.
     */
    public function stage(StagePluginReleaseData $source, PluginManifest $manifest, string $digest): PluginRelease
    {
        $known = $this->releases()->forVersion($manifest->version)->first();

        if ($known !== null) {
            $known->assertDigest($digest);

            return $known;
        }

        return PluginRelease::stagedFor($this, $source, $manifest, $digest);
    }

    /**
     * Stages a newer release only for the matching plugin, source, version and update check.
     */
    public function stageUpdate(PluginUpdate $update, StagedPackage $staged, string $digest): PluginRelease
    {
        $this->assertStagesUpdate($update, $staged);

        return $this->stage($staged->source, $staged->package->manifest, $digest);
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

        $choice = $this->projectPlugins()->forProject($workingFolder->projectId)->first()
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
            ->switchedOn()
            ->withGrant($data->grantRevision)
            ->with('release')
            ->option()
            ->getOrThrow(PluginRefused::grantMoved($data->grantRevision));

        $choice->release->assertDeclares($data->checkKey);

        $unfinishedRuns = $this->checkRuns()
            ->forWorkingFolder($data->workingFolder())
            ->forCheckKey($data->checkKey)
            ->forActorId($actor->actorId())
            ->cancellable()
            ->cursor();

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

    // ----------[ Asserts ]----------

    /**
     * Refuses a staged release that is not the newer one the running update check found for this plugin.
     */
    private function assertStagesUpdate(PluginUpdate $update, StagedPackage $staged): void
    {
        $source = $staged->source;
        $manifest = $staged->package->manifest;
        $selected = PluginVersion::read($update->version)->getOrThrow(PluginRefused::revisionMoved());
        $version = PluginVersion::read($manifest->version)->getOrThrow(PluginRefused::revisionMoved());

        $matches = $this->isCheckingUpdate($update->checkId) && $this->source === $source->origin()
            && $this->key === $manifest->key && $version->compare($selected) === 0;

        if (! $matches || ! $this->hasOlderReleasesThan($version)) {
            throw PluginRefused::revisionMoved();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Stores a check state and refreshes the plugin wherever it is shown.
     */
    private function keepUpdateCheck(string $key, PluginUpdateStatus $status): void
    {
        $time = CarbonImmutable::now();

        $check = PluginUpdateCheck::from([
            'key' => $key,
            'status' => $status,
            'at' => $time,
        ]);

        $this->update_check = new Some($check);

        $this->save();

        $this->raise(new PluginUpdateCheckChanged($this->id));
    }

    /**
     * Cancels the project's queued and running checks started under an older revision of its grant, so their findings
     * never arrive.
     */
    private function cancelChecksBefore(ProjectPlugin $choice): void
    {
        $stale = $this->checkRuns()
            ->forProject($choice->project_id)
            ->cancellable()
            ->beforeGrant($choice->grant_revision)
            ->cursor();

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

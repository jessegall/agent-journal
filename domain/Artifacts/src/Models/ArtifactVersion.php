<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use Domain\Artifacts\Data\VersionInteractionsData;
use Domain\Artifacts\Dto\InProgressMark;
use Domain\Artifacts\Dto\ScreenPlan;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Concerns\Api\ArtifactVersionRelationApi;
use Domain\Artifacts\Models\Concerns\HasSystemTie;
use Domain\Artifacts\Resources\ArtifactVersionResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;

/**
 * One version of an artifact, which never changes: who made it and what changed.
 *
 * @property string $id
 * @property string $artifact_id
 * @property int $number
 * @property string $actor_id
 * @property string $change
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property string|null $system_artifact_id
 * @property int|null $system_version
 * @property bool|null $is_interactive
 * @property bool $is_in_progress
 * @property-read Artifact $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> numbered(int $number)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> superseded()
 * @method static \App\Engine\Domains\ModelQuery<static> unheld()
 * @method static \App\Engine\Domains\ModelQuery<static> unsearched()
 *
 * @mixin \Eloquent
 */
#[KeepsNewest(self::KEPT)]
#[Table('artifact_versions')]
final class ArtifactVersion extends ChildModel implements Prunable
{
    use ArtifactVersionRelationApi;
    use BelongsToOneActor;
    use HasSystemTie;

    /**
     * The setting that holds how many versions beside the newest of each artifact are kept, over all artifacts.
     */
    public const string KEPT = 'artifacts.versions';

    /**
     * The setting that holds how many of its newest versions each artifact keeps.
     */
    public const string KEPT_EACH = 'artifacts.versions_per_artifact';

    // ----------[ Accessors ]----------

    /**
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'is_interactive' => 'boolean',
            'is_in_progress' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The version the artifact moved on to. Made only by a publish of its artifact.
     */
    public static function create(Artifact $artifact, Actor $actor, string $change): self
    {
        $version = new self();

        $version->setActor($actor);

        $version->artifact_id = $artifact->id;
        $version->number = $artifact->version;
        $version->change = $change;

        $version->setAttribute('system_artifact_id', $artifact->getAttribute('system_artifact_id'));
        $version->setAttribute('system_version', $artifact->getAttribute('system_version'));

        $version->save();

        return $version;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps that the version was published while screens of it were still worked on; refused for a marked name that is
     * no screen of it.
     */
    public function noteInProgress(InProgressMark $mark): void
    {
        $this->assertMarksScreens($mark);

        $this->setAttribute('is_in_progress', true);

        $this->save();
    }

    /**
     * Gives the new version its screens, one made before taken over and the others waiting; true when they have to be
     * asked for, as some wait and its actor had none waiting.
     *
     * @param  list<ScreenPlan>  $plans
     * @param  string  $rules  the number of the writer as it is now
     * @return bool
     */
    public function addScreens(array $plans, string $rules): bool
    {
        $wasPending = ArtifactScreen::query()->pendingFor($this->actor_id)->exists();
        $sources = array_map(static fn (ScreenPlan $plan): string => $plan->sourceDigest, $plans);

        /**
         * @var Collection<string, ArtifactScreen> $made
         */
        $made = new Collection();

        foreach (array_chunk(array_values(array_unique($sources)), 500) as $part) {
            $found = ArtifactScreen::query()->forArtifact($this->artifact_id)
                ->madeFrom($part, $rules)
                ->selectRaw('distinct on (source_digest) *')
                ->orderBy('source_digest')->orderByDesc('id')->get();

            $made = $made->merge($found->keyBy('source_digest'));
        }

        $waits = false;

        foreach ($plans as $plan) {
            $screen = ArtifactScreen::create($this, $plan);
            $same = $made->get($plan->sourceDigest);

            if ($same === null) {
                $waits = true;

                continue;
            }

            $screen->copyOutcomeOf($same);

            $this->keepFileOf($screen);
        }

        ArtifactScreen::supersede($this);

        return $waits && ! $wasPending;
    }

    /**
     * Takes over what the writer of the number already made of the same source; false when nothing was made of it.
     */
    public function takeOverMade(ArtifactScreen $screen, string $rules): bool
    {
        $made = ArtifactScreen::query()->forArtifact($this->artifact_id)
            ->madeFrom([$screen->source_digest], $rules)->first();

        if ($made === null) {
            return false;
        }

        // The old file goes with the next sweep, as no version names it any more.
        foreach ($screen->file_digest as $digest) {
            ArtifactFile::detachFinished($this->id, $digest);
        }

        $screen->copyOutcomeOf($made);

        $this->keepFileOf($screen);

        return true;
    }

    /**
     * Keeps whether the version has anything to play.
     */
    public function noteInteractions(VersionInteractionsData $data): void
    {
        $this->fillFromData($data);

        $this->save();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the version has screens and none of them is still to be made.
     */
    public function hasOnlyMadeScreens(): bool
    {
        return ArtifactScreen::query()->forVersion($this->id)->exists()
            && ArtifactScreen::pendingVersionsAmong([$this->id]) === [];
    }

    /**
     * Whether it has anything to play; false while it was not searched.
     */
    public function isInteractive(): bool
    {
        return $this->is_interactive === true;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Artifact, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Artifact::class, 'artifact_id');
    }

    // ----------[ Getters ]----------

    /**
     * Its files by their names.
     *
     * @return Collection<string, ArtifactFile>
     */
    public function files(): Collection
    {
        return ArtifactFile::query()->forVersion($this->id)->inPartsById()
            ->keyBy(static fn (ArtifactFile $file): string => $file->name->get())
            ->collect();
    }

    /**
     * The files it draws with of the version of the design system it was drawn with; none without one.
     *
     * @return Collection<string, ArtifactFile>
     */
    public function systemFiles(): Collection
    {
        $version = (int) $this->getAttribute('system_version');

        return Option::fromValue($this->getAttribute('system_artifact_id'))
            ->flatMap(Artifact::findById(...))
            ->flatMap(static fn (Artifact $system): Option => $system->versionNumbered($version))
            ->map(static fn (ArtifactVersion $kept): Collection => $kept->drawingFiles())
            ->getOrCall(static fn (): Collection => new Collection());
    }

    /**
     * The files of it that a screen drawn with a design system takes: its values, stylesheet and fonts.
     *
     * @return Collection<string, ArtifactFile>
     */
    public function drawingFiles(): Collection
    {
        return ArtifactFile::query()->forVersion($this->id)->drawnWith()->inPartsById()
            ->keyBy(static fn (ArtifactFile $file): string => $file->name->get())
            ->collect();
    }

    /**
     * Every version but the newest of each artifact, the newest first.
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(Artifact::query())->scopes([
            'superseded' => [],
            'unheld' => [],
        ])->orderByDesc('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactVersionResource
    {
        return ArtifactVersionResource::from($this);
    }

    /**
     * The plans of the screens of the version, to make them again for another.
     *
     * @return list<ScreenPlan>
     */
    public function screenPlans(): array
    {
        return collect($this->screens())->map(static fn (ArtifactScreen $screen): ScreenPlan => new ScreenPlan(
            $screen->name,
            $screen->title,
            $screen->width,
            $screen->height,
            $screen->position,
            $screen->source_digest,
        ))
            ->values()
            ->all();
    }

    /**
     * The digest of each of its files by its name.
     *
     * @return array<string, string>
     */
    public function digests(): array
    {
        return ArtifactFile::digestsOf($this->files());
    }

    /**
     * Its screens in their order.
     *
     * @return list<ArtifactScreen>
     */
    public function screens(): array
    {
        return iterator_to_array(ArtifactScreen::query()->forVersion($this->id)->orderBy('id')->inParts(), false);
    }

    /**
     * The names of its screens.
     *
     * @return list<string>
     */
    public function screenNames(): array
    {
        return array_column($this->screenPlans(), 'name');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a marked name that is no screen of the version.
     */
    private function assertMarksScreens(InProgressMark $mark): void
    {
        $screens = $this->screenNames();

        foreach (array_diff($mark->screens, [InProgressMark::ALL_SCREENS, ...$screens]) as $name) {
            throw ArtifactRefused::markedNoScreen($name, $screens);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Keeps the finished file of a screen taken over for as long as the version is kept.
     */
    private function keepFileOf(ArtifactScreen $screen): void
    {
        foreach ($screen->file_digest as $digest) {
            ArtifactFile::finished($this->actor_id, $digest, (int) $screen->file_size, new Some($this));
        }
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the versions to the one with the number.
     *
     * @param  Builder<self>  $query
     * @param  int  $number
     */
    #[Scope]
    protected function numbered(Builder $query, int $number): void
    {
        $query->where('number', $number);
    }

    /**
     * Limits the versions to those not searched for anything to play.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unsearched(Builder $query): void
    {
        $query->whereNull('is_interactive');
    }

    /**
     * Leaves out the versions a frozen copy is of, and those of a design system that are chosen or made with.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unheld(Builder $query): void
    {
        $query->whereNotExists(static fn (Query\Builder $copied): Query\Builder => $copied
            ->from('artifact_releases')
            ->whereColumn('artifact_releases.artifact_id', 'artifact_versions.artifact_id')
            ->whereColumn('artifact_releases.version', 'artifact_versions.number'))
            ->whereNotExists(static fn (Query\Builder $chosen): Query\Builder => $chosen
                ->from('artifact_system_choices')
                ->whereColumn('artifact_system_choices.artifact_id', 'artifact_versions.artifact_id')
                ->whereColumn('artifact_system_choices.version', 'artifact_versions.number'))
            ->whereNotExists(static fn (Query\Builder $made): Query\Builder => $made
                ->from('artifacts')
                ->whereColumn('artifacts.system_artifact_id', 'artifact_versions.artifact_id')
                ->whereColumn('artifacts.system_version', 'artifact_versions.number'))
            ->whereNotExists(static fn (Query\Builder $drawn): Query\Builder => $drawn
                ->from('artifact_versions', 'drawn')
                ->whereColumn('drawn.system_artifact_id', 'artifact_versions.artifact_id')
                ->whereColumn('drawn.system_version', 'artifact_versions.number'));
    }

    /**
     * Leaves out the version each artifact stands at.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function superseded(Builder $query): void
    {
        $query->whereNotExists(static fn (Query\Builder $current): Query\Builder => $current
            ->from('artifacts')
            ->whereColumn('artifacts.id', 'artifact_versions.artifact_id')
            ->whereColumn('artifacts.version', 'artifact_versions.number'));
    }
}

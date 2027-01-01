<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Events\ScratchVolumeEvent;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Data\UnusedVolumeListItemData;
use Domain\Projects\Enums\VolumeContent;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Events\VolumeEvent;
use Domain\Projects\Models\Concerns\Api\UnusedVolumeRelationApi;
use Domain\Projects\Resources\UnusedVolumeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Query;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Override;

/**
 * A volume of this installation the journal cannot recognise for sure, as the last inspection found it.
 *
 * @property string $id
 * @property string $name
 * @property VolumeFault $fault
 * @property string $made_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $project_id
 * @property ClearableOption<VolumeInspectionData> $inspection
 * @property ClearableOption<string> $scratch_volume_id
 * @property ClearableOption<string> $agent_name
 * @property ClearableOption<string> $installation_id
 * @property ClearableOption<int> $size_bytes
 * @property CarbonImmutable $look_due_at
 * @property-read Project|null $project
 * @property-read ScratchVolume|null $scratchVolume
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> deletableTogether()
 * @method static \App\Engine\Domains\ModelQuery<static> dueForLook()
 * @method static \App\Engine\Domains\ModelQuery<static> forInstalls(list<string> $installKeys)
 * @method static \App\Engine\Domains\ModelQuery<static> forSameInstall(self $volume)
 * @method static \App\Engine\Domains\ModelQuery<static> inListOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestMadeFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> notDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> notNamed(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> oneOfEachInstall()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> seenBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withFaults(list<\Domain\Projects\Enums\VolumeFault> $faults)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutSize()
 *
 * @mixin \Eloquent
 */
#[Table('unused_volumes')]
#[ReloadSignal(VolumeEvent::class, ScratchVolumeEvent::class)]
final class UnusedVolume extends RootModel implements ListedRecord
{
    use UnusedVolumeRelationApi;

    /**
     * What stands for the install of every volume without a label.
     */
    public const string UNKNOWN_INSTALL = 'unknown';

    /**
     * @column inspection \App\Engine\Options\ClearableOption<\App\Engine\Docker\Data\VolumeInspectionData>
     * @column size_bytes \App\Engine\Options\ClearableOption<int>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fault' => VolumeFault::class,
            'look_due_at' => 'immutable_datetime',
            'inspection' => ClearableOption::asCast(VolumeInspectionData::class),
            'project_id' => ClearableOption::class,
            'scratch_volume_id' => ClearableOption::class,
            'agent_name' => ClearableOption::class,
            'installation_id' => ClearableOption::class,
            'size_bytes' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the volume down, or why it needs a look now when it is known already.
     */
    public static function createOrUpdate(UnusedVolumeData $data): self
    {
        $volume = self::query()->named($data->name)->firstOrNew();

        $volume->fillFromData($data);

        if (! $volume->exists) {
            $volume->look_due_at = CarbonImmutable::now();
        }

        $volume->save();

        return $volume;
    }

    // ----------[ Mutations ]----------

    /**
     * Forgets every volume but the named ones, as they need no look any more. No volume itself is touched.
     *
     * @param  list<string>  $names
     */
    public static function forgetAllBut(array $names): void
    {
        self::query()->notNamed($names)->delete();
    }

    /**
     * Gives each volume of an earlier install the size that was measured, unless it has one.
     *
     * @param  array<string, int>  $sizes  the bytes by the name of the volume
     */
    public static function recordSizes(array $sizes): void
    {
        foreach (self::query()->withoutSize()->inPartsById() as $volume) {
            foreach (Option::fromArraysValue($sizes, $volume->name) as $bytes) {
                $volume->size_bytes = new Some($bytes);

                $volume->save();
            }
        }
    }

    /**
     * Sets when the folders of the volumes are looked in again.
     *
     * @param  list<string>  $volumeIds
     * @param  CarbonInterface  $dueAt
     */
    public static function lookAgainAt(array $volumeIds, CarbonInterface $dueAt): void
    {
        self::query()->havingOneOf('id', $volumeIds)->toBase()->update(['look_due_at' => $dueAt]);
    }

    // ----------[ Relations ]----------

    /**
     * The record of the own folder of the deleted agent whose files the volume holds.
     *
     * @return BelongsTo<ScratchVolume, $this>
     */
    public function scratchVolume(): BelongsTo
    {
        return $this->belongsTo(ScratchVolume::class);
    }

    /**
     * The project of the unused volume.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    // ----------[ Getters ]----------

    /**
     * What the volume holds, in words: the project with what the files are, or the agent whose files they are; its own name
     * when it is neither's.
     */
    public function label(): string
    {
        foreach ($this->agent_name as $agentName) {
            return __('projects.unknown_volume.agent_label', ['name' => $agentName]);
        }

        return Option::fromValue($this->project)
            ->flatMap(fn (Project $project): Option => $project->filesLabelAt($this->name))
            ->getOrElse($this->name);
    }

    /**
     * The id of the installation that made the volume, or what stands for it on one without a label.
     */
    public function installKey(): string
    {
        return $this->installation_id->getOrElse(self::UNKNOWN_INSTALL);
    }

    /**
     * What the volume holds, by its label.
     */
    public function content(): VolumeContent
    {
        $purpose = $this->inspection->flatMap(self::purposeOf(...));

        return VolumeContent::ofPurpose($purpose);
    }

    /**
     * When the volume was made, in the time zone of the journal.
     */
    public function madeAt(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->made_at)->setTimezone(config('app.timezone'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UnusedVolumeResource
    {
        return UnusedVolumeResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return UnusedVolumeListItemData::from($this);
    }

    // ----------[ Internals ]----------

    /**
     * What Docker says the volume was made for.
     *
     * @param  VolumeInspectionData  $inspection
     * @return Option<string>
     */
    private static function purposeOf(VolumeInspectionData $inspection): Option
    {
        return $inspection->purpose();
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the volumes that are still there: not those of an agent whose files were deleted since the last inspection.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notDeleted(Builder $query): void
    {
        $query->where(
            static fn (Builder $kept): Builder => $kept->whereNull('scratch_volume_id')->orHas('scratchVolume'),
        );
    }

    /**
     * Keeps the volumes a user may delete all at once: not the files of a deleted agent, which are looked at one by one, and
     * not what another journal made, which may still use it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function deletableTogether(Builder $query): void
    {
        $query->whereNull('scratch_volume_id')->whereNot('fault', VolumeFault::OtherJournal);
    }

    /**
     * Keeps every volume of this journal, and the newest of each earlier install, picked by the database. All without a
     * label count as one install.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oneOfEachInstall(Builder $query): void
    {
        $query->where(self::ownOrNewestOfInstall(...));
    }

    /**
     * Keeps the volumes the same earlier install made as this one, itself too.
     *
     * @param  Builder<self>  $query
     * @param  self  $volume
     */
    #[Scope]
    protected function forSameInstall(Builder $query, self $volume): void
    {
        $query->scopes(['forInstalls' => [[$volume->installKey()]]]);
    }

    /**
     * Keeps what the earlier installs with these keys made.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $installKeys
     */
    #[Scope]
    protected function forInstalls(Builder $query, array $installKeys): void
    {
        $unknown = self::UNKNOWN_INSTALL;

        $query->where('fault', VolumeFault::OtherJournal)
            ->whereIn(DB::raw("coalesce(installation_id, '{$unknown}')"), $installKeys);
    }

    /**
     * Keeps the volumes of earlier installs that were not measured yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutSize(Builder $query): void
    {
        $query->where('fault', VolumeFault::OtherJournal)->whereNull('size_bytes');
    }

    /**
     * Puts first what a user has to look at, then what goes by itself, and last the earlier installs: the newest first, and
     * those without a label at the end.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inListOrder(Builder $query): void
    {
        $query->orderByRaw('case fault when ? then 2 when ? then 1 else 0 end', [
            VolumeFault::OtherJournal->value,
            VolumeFault::LeftAfterWork->value,
        ]);

        $query->orderByRaw('case when fault = ? and installation_id is null then 1 else 0 end', [
            VolumeFault::OtherJournal->value,
        ]);

        $query->orderByRaw('case when fault = ? then made_at end desc nulls last', [VolumeFault::OtherJournal->value]);

        $query->orderBy('name');
    }

    /**
     * Puts the volumes made last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestMadeFirst(Builder $query): void
    {
        $query->orderByDesc('made_at')->orderByDesc('id');
    }

    /**
     * Keeps the volume of that name.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function named(Builder $query, string $name): void
    {
        $query->where('name', $name);
    }

    /**
     * Keeps the volumes with none of the names.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $names
     */
    #[Scope]
    protected function notNamed(Builder $query, array $names): void
    {
        $query->whereNotIn('name', $names);
    }

    /**
     * Keeps the volumes whose folder is due to be looked in, the longest waiting first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueForLook(Builder $query): void
    {
        $query->where('look_due_at', '<=', CarbonImmutable::now())->orderBy('look_due_at');
    }

    /**
     * Keeps the volumes unused for one of the reasons.
     *
     * @param  Builder<self>  $query
     * @param  list<VolumeFault>  $faults
     */
    #[Scope]
    protected function withFaults(Builder $query, array $faults): void
    {
        $query->whereIn('fault', $faults);
    }

    /**
     * Keeps the volumes an inspection first found before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function seenBefore(Builder $query, CarbonInterface $time): void
    {
        $query->where('created_at', '<=', $time);
    }

    /**
     * Puts the volumes in the order of their names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderBy('name');
    }

    /**
     * Narrows the volumes to those of this journal and the newest of each other install.
     *
     * @param  Builder<self>  $kept
     */
    private static function ownOrNewestOfInstall(Builder $kept): void
    {
        $kept->whereNot('fault', VolumeFault::OtherJournal)->orWhereIn('id', self::newestOfEachInstall(...));
    }

    /**
     * Selects the id of the newest volume of each other install.
     */
    private static function newestOfEachInstall(Query\Builder $volumes): void
    {
        $volumes->from('unused_volumes')
            ->selectRaw('distinct on (installation_id) id')
            ->where('fault', VolumeFault::OtherJournal)
            ->orderBy('installation_id')
            ->orderByDesc('made_at')
            ->orderByDesc('id');
    }
}

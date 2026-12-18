<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Projects\Events\ScratchVolumeEvent;
use App\Engine\Projects\Models\ScratchVolume;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Carbon\CarbonInterface;
use Domain\Projects\Data\UnusedVolumeData;
use Domain\Projects\Data\UnusedVolumeListItemData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Events\VolumeEvent;
use Domain\Projects\Models\Concerns\Api\UnusedVolumeRelationApi;
use Domain\Projects\Resources\UnusedVolumeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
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
 * @property-read ClearableOption<string> $project_id
 * @property-write string|Option<string> $project_id
 * @property-read ClearableOption<VolumeInspectionData> $inspection
 * @property-write VolumeInspectionData|Option<VolumeInspectionData> $inspection
 * @property-read ClearableOption<string> $scratch_volume_id
 * @property-write string|Option<string> $scratch_volume_id
 * @property-read ClearableOption<string> $agent_name
 * @property-write string|Option<string> $agent_name
 * @property-read Project|null $project
 * @property-read ScratchVolume|null $scratchVolume
 * @property-read ProjectStorage|null $storage
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notDeleted()
 * @method static \App\Engine\Domains\ModelQuery<static> notNamed(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> seenBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withFaults(list<\Domain\Projects\Enums\VolumeFault> $faults)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutAgentFiles()
 *
 * @mixin \Eloquent
 */
#[Table('unused_volumes')]
#[ReloadSignal(VolumeEvent::class, ScratchVolumeEvent::class)]
final class UnusedVolume extends RootModel implements ListedRecord
{
    use UnusedVolumeRelationApi;

    /**
     * @column inspection \App\Engine\Options\ClearableOption<\App\Engine\Docker\Data\VolumeInspectionData>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fault' => VolumeFault::class,
            'inspection' => ClearableOption::asCast(VolumeInspectionData::class),
            'project_id' => ClearableOption::class,
            'scratch_volume_id' => ClearableOption::class,
            'agent_name' => ClearableOption::class,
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

    // ----------[ Relations ]----------

    /**
     * The files of a project the volume holds.
     *
     * @return HasOne<ProjectStorage, $this>
     */
    public function storage(): HasOne
    {
        return $this->hasOne(ProjectStorage::class, 'location', 'name');
    }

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

        return $this->findStorage()->map(self::labelOf(...))->getOrElse($this->name);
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
     * The project's name with what its files are.
     */
    private static function labelOf(ProjectStorage $storage): string
    {
        return __('projects.unknown_volume.label', ['project' => $storage->root->name, 'files' => $storage->label()]);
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
     * Keeps the volumes that hold no files of a deleted agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutAgentFiles(Builder $query): void
    {
        $query->whereNull('scratch_volume_id');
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
}

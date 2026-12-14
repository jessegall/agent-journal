<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Casts\OptionCast;
use App\Engine\Docker\Data\VolumeInspectionData;
use App\Engine\Domains\RootModel;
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
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;
use PhpOption\Option;

/**
 * A volume of this installation the journal cannot recognise for sure, as the last inspection found it.
 *
 * @property string $id
 * @property string $name
 * @property VolumeFault $fault
 * @property string $made_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Option<string> $project_id
 * @property Option<VolumeInspectionData> $inspection
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notNamed(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> seenBefore(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> withFaults(list<\Domain\Projects\Enums\VolumeFault> $faults)
 *
 * @mixin \Eloquent
 */
#[Table('unused_volumes')]
final class UnusedVolume extends RootModel implements ListedRecord
{
    use UnusedVolumeRelationApi;

    /**
     * @column inspection \PhpOption\Option<\App\Engine\Docker\Data\VolumeInspectionData>
     *
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fault' => VolumeFault::class,
            'inspection' => OptionCast::class.':'.VolumeInspectionData::class,
            'project_id' => OptionCast::class,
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

    // ----------[ Getters ]----------

    /**
     * What the volume holds, in words: the project with what the files are; its own name when it is no project's.
     */
    public function label(): string
    {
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

    // ----------[ Internals ]----------

    /**
     * The project's name with what its files are.
     */
    private static function labelOf(ProjectStorage $storage): string
    {
        return __('projects.unknown_volume.label', ['project' => $storage->root->name, 'files' => $storage->label()]);
    }

    // ----------[ Queries ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            VolumeEvent::class,
        ];
    }

    /**
     * Forgets every volume but the named ones, as they need no look any more. No volume itself is touched.
     *
     * @param  list<string>  $names
     */
    public static function forgetAllBut(array $names): void
    {
        self::query()->notNamed($names)->delete();
    }

    // ----------[ Scopes ]----------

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

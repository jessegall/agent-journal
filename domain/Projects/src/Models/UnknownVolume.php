<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Domains\RootModel;
use App\Http\Data\ListPageItemData;
use App\Http\Pages\Contracts\ListedRecord;
use Domain\Projects\Data\UnknownVolumeData;
use Domain\Projects\Data\UnknownVolumeListItemData;
use Domain\Projects\Enums\VolumeFault;
use Domain\Projects\Resources\UnknownVolumeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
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
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notNamed(list<string> $names)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('unknown_volumes')]
final class UnknownVolume extends RootModel implements ListedRecord
{
    /**
     * @return array<string, mixed>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'fault' => VolumeFault::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Writes the volume down, or why it needs a look now when it is known already.
     */
    public static function createOrUpdate(UnknownVolumeData $data): self
    {
        $volume = self::query()->named($data->name)->firstOrNew();

        $volume->fillFromData($data);

        $volume->save();

        return $volume;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): UnknownVolumeResource
    {
        return UnknownVolumeResource::from($this);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return UnknownVolumeListItemData::from($this);
    }

    // ----------[ Queries ]----------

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

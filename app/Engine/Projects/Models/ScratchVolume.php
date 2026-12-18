<?php

declare(strict_types=1);

namespace App\Engine\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\VolumePurpose;
use App\Engine\Domains\RootModel;
use App\Engine\Options\Option;
use App\Engine\Projects\Data\DeleteScratchVolumeData;
use App\Engine\Projects\Dto\ScratchFolder;
use App\Engine\Projects\Events\ScratchVolumeDeleted;
use App\Engine\Projects\Resources\ScratchVolumeResource;
use App\Engine\Projects\StorageFormat;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * The lasting volume of an actor without a project, behind its scratch folder, so its files outlive its container.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $generation
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property int $format
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('scratch_volumes')]
final class ScratchVolume extends RootModel
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'format' => StorageFormat::CURRENT,
    ];

    // ----------[ Constructors ]----------

    /**
     * The actor's scratch volume, written down the first time it is first needed.
     */
    public static function of(string $actorId): self
    {
        $volume = self::query()->forActorId($actorId)->firstOrNew();

        if (! $volume->exists) {
            $volume->actor_id = $actorId;
            $volume->generation = Str::lower((string) Str::ulid());

            $volume->save();
        }

        return $volume;
    }

    // ----------[ Mutations ]----------

    /**
     * Deletes the record of the folder, when nothing uses the folder and it holds what the user agreed to lose.
     *
     * @param  Option<ScratchFolder>  $folder  none when Docker does not hold the volume
     * @param  DeleteScratchVolumeData  $data
     */
    public function deleteAgreed(Option $folder, DeleteScratchVolumeData $data): void
    {
        StorageFormat::assertKnown($this->format);

        foreach ($folder as $found) {
            $found->assertDeletable($data->agreedDigest);
        }

        $this->delete();

        $this->raise(new ScratchVolumeDeleted($this->actor_id));
    }

    // ----------[ Getters ]----------

    /**
     * The name and labels of the volume in the agents' Docker.
     */
    public function reservation(string $installationId): VolumeReservation
    {
        return VolumeReservation::of($installationId, $this->id, $this->generation, VolumePurpose::Scratch);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ScratchVolumeResource
    {
        return ScratchVolumeResource::from($this);
    }
}

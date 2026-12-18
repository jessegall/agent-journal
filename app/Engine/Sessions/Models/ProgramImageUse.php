<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Models\Concerns\Api\ProgramImageUseRelationApi;
use App\Engine\Sessions\Resources\ProgramImageUseResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * A hold on a built image for one use, such as a copy into another image, a login or a run, until it runs out.
 *
 * @property string $id
 * @property string $program_image_id
 * @property string $reservation_key
 * @property CarbonImmutable $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProgramImage $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forKey(string $reservationKey)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('program_image_uses')]
final class ProgramImageUse extends ChildModel
{
    use ProgramImageUseRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its image, for the change's use until the change's time.
     */
    public static function create(ProgramImage $image, ImageChange $change): self
    {
        $use = new self();

        $use->setProgramImage($image);

        $use->fillColumnsFrom($change, 'expiresAt');

        $use->reservation_key = $change->useKey->get();

        $use->save();

        return $use;
    }

    // ----------[ Mutations ]----------

    /**
     * Holds the image for the use until the change's time.
     */
    public function renew(ImageChange $change): void
    {
        $this->fillColumnsFrom($change, 'expiresAt');

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<ProgramImage, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(ProgramImage::class, 'program_image_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProgramImageUseResource
    {
        return ProgramImageUseResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the holds to the one of the use.
     *
     * @param  Builder<self>  $query
     * @param  string  $reservationKey
     */
    #[Scope]
    protected function forKey(Builder $query, string $reservationKey): void
    {
        $query->where('reservation_key', $reservationKey);
    }
}

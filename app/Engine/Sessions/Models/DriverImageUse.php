<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\ChildModel;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Models\Concerns\Api\DriverImageUseRelationApi;
use App\Engine\Sessions\Resources\DriverImageUseResource;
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
 * @property string $driver_image_id
 * @property string $reservation_key
 * @property CarbonImmutable $expires_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read \App\Engine\Sessions\Models\DriverImage $root
 * @method static \App\Engine\Domains\ModelQuery<static> forKey(string $reservationKey)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @mixin \Eloquent
 */
#[Table('driver_image_uses')]
final class DriverImageUse extends ChildModel
{
    use DriverImageUseRelationApi;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return ['expires_at' => 'immutable_datetime'];
    }

    // ----------[ Constructors ]----------

    /**
     * Made only by its image, for the change's use until the change's time.
     */
    public static function create(DriverImage $image, ImageChange $change): self
    {
        $use = new self();

        $use->setDriverImage($image);

        $use->expires_at = $change->expiresAt;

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
        $this->expires_at = $change->expiresAt;

        $this->save();
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<DriverImage, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(DriverImage::class, 'driver_image_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverImageUseResource
    {
        return DriverImageUseResource::from($this);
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

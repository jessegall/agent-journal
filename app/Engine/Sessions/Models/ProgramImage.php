<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Enums\ProgramImageStatus;
use App\Engine\Sessions\Events\ProgramImageHeld;
use App\Engine\Sessions\Events\ProgramImagePublished;
use App\Engine\Sessions\Events\ProgramImageRemoved;
use App\Engine\Sessions\Events\ProgramImageRetired;
use App\Engine\Sessions\Exceptions\ProgramImageRefused;
use App\Engine\Sessions\Models\Concerns\Api\ProgramImageRelationApi;
use App\Engine\Sessions\Resources\ProgramImageResource;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A built image of the inventory: reserved under its private tag before it is built, published as the one image of its
 * key on its installation, machine and platform, held while something uses it, retired and at last removed.
 *
 * @property string $id
 * @property string $installation
 * @property string $machine
 * @property string $platform
 * @property string $content_key
 * @property string $private_tag
 * @property int $generation
 * @property-read ClearableOption<string> $owner_hash
 * @property-write string|Option<string> $owner_hash
 * @property CarbonImmutable|null $expires_at
 * @property ProgramImageStatus $status
 * @property-read ClearableOption<string> $image_digest
 * @property-write string|Option<string> $image_digest
 * @property-read ClearableOption<string> $last_used_at
 * @property-write string|Option<string>|\DateTimeInterface $last_used_at
 * @property-read ClearableOption<string> $removed_at
 * @property-write string|Option<string>|\DateTimeInterface $removed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ProgramImageUse> $uses
 * @property-read int|null $uses_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> idleSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> neverUsedSince(\Carbon\CarbonInterface $time)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> winnerFor(\App\Engine\Sessions\Dto\ImageChange $change)
 * @method static \App\Engine\Domains\ModelQuery<static> withTag(string $tag)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutKeys(list<string> $keys)
 *
 * @mixin \Eloquent
 */
#[Table('program_images')]
final class ProgramImage extends RootModel
{
    use ProgramImageRelationApi;

    /**
     * @column status \App\Engine\Sessions\Enums\ProgramImageStatus
     * @column image_digest \App\Engine\Options\ClearableOption<string>
     * @column owner_hash \App\Engine\Options\ClearableOption<string>
     * @column last_used_at \App\Engine\Options\ClearableOption<string>
     * @column removed_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => ProgramImageStatus::class,
            'generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'owner_hash' => ClearableOption::class,
            'image_digest' => ClearableOption::class,
            'last_used_at' => ClearableOption::class,
            'removed_at' => ClearableOption::class,
        ];
    }

    // ----------[ Mutations ]----------

    /**
     * Publishes the image as the one of its key; when another won first, this one is retired and the winner given back.
     *
     * @param  Option<self>  $winner
     * @param  ImageChange  $change
     * @return self
     *
     * @throws ProgramImageRefused
     */
    public function publish(Option $winner, ImageChange $change): self
    {
        $this->assertOwnedBy($change);

        foreach ($winner->filter(fn (self $published): bool => $published->isNot($this)) as $published) {
            $this->retire();

            return $published;
        }

        $this->status = ProgramImageStatus::Published;

        $this->image_digest = $change->imageDigest;

        $this->last_used_at = now();

        $this->owner_hash->clear();

        $this->expires_at = null;

        $this->save();

        $this->raise(new ProgramImagePublished($this->id));

        return $this;
    }

    /**
     * Holds the published image for the use until the change's time, renewing a hold the use had.
     *
     * @param  ImageChange  $change
     * @return self
     *
     * @throws ProgramImageRefused
     */
    public function hold(ImageChange $change): self
    {
        $this->assertPublished($change);

        $useKey = $change->useKey->getOrThrow(ProgramImageRefused::missing($change->tag->get()));

        $held = $this->firstUseOfKey($useKey);

        foreach ($held as $use) {
            $use->renew($change);
        }

        if ($held->isEmpty()) {
            $this->createUse($change);

            $this->last_used_at = now();

            $this->save();
        }

        $this->raise(new ProgramImageHeld($this->id));

        return $this;
    }

    /**
     * Lets go of the use's hold on the image.
     */
    public function release(ImageChange $change): self
    {
        foreach ($change->useKey as $useKey) {
            foreach ($this->firstUseOfKey($useKey) as $use) {
                $use->delete();
            }
        }

        return $this;
    }

    /**
     * Retires the image, so no new start takes it and its tag can be removed.
     */
    public function retire(): self
    {
        $this->status = ProgramImageStatus::Retired;

        $this->save();

        $this->raise(new ProgramImageRetired($this->id));

        return $this;
    }

    /**
     * Records that Docker no longer holds the image's tag.
     */
    public function stampRemoval(): self
    {
        $this->status = ProgramImageStatus::Removed;
        $this->removed_at = now();

        $this->save();

        $this->raise(new ProgramImageRemoved($this->id));

        return $this;
    }

    // ----------[ Relations ]----------

    /**
     * The holds that keep the image from removal.
     *
     * @return HasMany<ProgramImageUse, $this>
     */
    public function uses(): HasMany
    {
        return $this->hasMany(ProgramImageUse::class);
    }

    /**
     * The hold of one use.
     *
     * @param  string  $useKey
     * @return HasMany<ProgramImageUse, $this>
     */
    public function useOfKey(string $useKey): HasMany
    {
        return $this->uses()->forKey($useKey);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProgramImageResource
    {
        return ProgramImageResource::from($this);
    }

    /**
     * The image after the change: a reservation made or renewed, the winner of its key once published, a use held or
     * let go, retired or stamped as removed. A change by another owner, after the reservation ran out or under an older
     * generation is refused.
     *
     * @param  ImageChange  $change
     * @return self
     *
     * @throws ProgramImageRefused
     */
    public static function record(ImageChange $change): self
    {
        $current = self::query()->withTag($change->tag->get())->lockForUpdate()->option();
        $winner = self::query()->winnerFor($change)->lockForUpdate()->option();

        return match ($change->operation) {
            ImageOperation::Reserve => self::reserve($current, $change),
            ImageOperation::Publish => self::existing($current, $change)->publish($winner, $change),
            ImageOperation::Hold => self::existing($current, $change)->hold($change),
            ImageOperation::Release => self::existing($current, $change)->release($change),
            ImageOperation::Retire => self::existing($current, $change)->retire(),
            ImageOperation::StampRemoval => self::existing($current, $change)->stampRemoval(),
        };
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change by another owner, under an older generation, or after the reservation ran out.
     *
     * @param  ImageChange  $change
     *
     * @throws ProgramImageRefused
     */
    private function assertOwnedBy(ImageChange $change): void
    {
        if (! $this->owner_hash->isSameAs($change->ownerHash)) {
            throw ProgramImageRefused::notOwner($this->private_tag);
        }

        if ($this->generation !== $change->generation) {
            throw ProgramImageRefused::staleGeneration($this->private_tag);
        }

        if ($this->expires_at === null || $this->expires_at->isPast()) {
            throw ProgramImageRefused::expired($this->private_tag);
        }
    }

    /**
     * Refuses a hold on an image that is not published.
     *
     * @param  ImageChange  $change
     *
     * @throws ProgramImageRefused
     */
    private function assertPublished(ImageChange $change): void
    {
        if ($this->status->isNot(ProgramImageStatus::Published)) {
            throw ProgramImageRefused::missing($change->tag->get());
        }
    }

    // ----------[ Internals ]----------

    /**
     * A reservation of the change's tag: made anew, or renewed by the owner who made it.
     *
     * @param  Option<self>  $current
     * @param  ImageChange  $change
     * @return self
     *
     * @throws ProgramImageRefused
     */
    private static function reserve(Option $current, ImageChange $change): self
    {
        foreach ($current as $image) {
            $image->assertOwnedBy($change);

            $image->expires_at = $change->expiresAt;

            $image->save();

            return $image;
        }

        $image = new self();

        $image->installation = $change->installation;
        $image->machine = $change->machine;
        $image->platform = $change->platform;

        $image->content_key = $change->key;
        $image->private_tag = $change->tag->get();
        $image->generation = $change->generation;
        $image->owner_hash = $change->ownerHash;
        $image->expires_at = $change->expiresAt;

        $image->status = ProgramImageStatus::Reserved;

        $image->save();

        return $image;
    }

    /**
     * The image of the change's tag; refused when the inventory holds none.
     *
     * @param  Option<self>  $current
     * @param  ImageChange  $change
     * @return self
     *
     * @throws ProgramImageRefused
     */
    private static function existing(Option $current, ImageChange $change): self
    {
        return $current->getOrThrow(ProgramImageRefused::missing($change->tag->get()));
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the images to the one of the private tag.
     *
     * @param  Builder<self>  $query
     * @param  string  $tag
     */
    #[Scope]
    protected function withTag(Builder $query, string $tag): void
    {
        $query->where('private_tag', $tag);
    }

    /**
     * Limits the images to the one published for the change's key on its installation, machine and platform.
     *
     * @param  Builder<self>  $query
     * @param  ImageChange  $change
     */
    #[Scope]
    protected function winnerFor(Builder $query, ImageChange $change): void
    {
        $query->where('installation', $change->installation)
            ->where('machine', $change->machine)
            ->where('platform', $change->platform)
            ->where('content_key', $change->key)
            ->where('status', ProgramImageStatus::Published);
    }

    /**
     * Limits the images to those made before the time and never used.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function neverUsedSince(Builder $query, CarbonInterface $time): void
    {
        $query->whereNull('last_used_at')->where('created_at', '<', $time);
    }

    /**
     * Limits the images to those Docker may still hold that nothing used or held since the time; one that was never used
     * counts from when it was reserved.
     *
     * @param  Builder<self>  $query
     * @param  CarbonInterface  $time
     */
    #[Scope]
    protected function idleSince(Builder $query, CarbonInterface $time): void
    {
        $now = CarbonImmutable::now();

        $query->where('status', '!=', ProgramImageStatus::Removed)
            ->where(static fn (Builder $idle): Builder => $idle->where('last_used_at', '<', $time)->orWhere->neverUsedSince($time))
            ->where(
                static fn (Builder $reserved): Builder => $reserved->whereNull('expires_at')->orWhere('expires_at', '<', $now),
            )
            ->whereDoesntHave('uses', static fn (Builder $uses): Builder => $uses->where('expires_at', '>', $now));
    }

    /**
     * Limits the images to those of none of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function withoutKeys(Builder $query, array $keys): void
    {
        $query->whereNotIn('content_key', $keys);
    }
}

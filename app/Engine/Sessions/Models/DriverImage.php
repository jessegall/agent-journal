<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\ImageChange;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Enums\ImageOperation;
use App\Engine\Sessions\Events\DriverImageHeld;
use App\Engine\Sessions\Events\DriverImagePublished;
use App\Engine\Sessions\Events\DriverImageRemoved;
use App\Engine\Sessions\Events\DriverImageReserved;
use App\Engine\Sessions\Events\DriverImageRetired;
use App\Engine\Sessions\Exceptions\DriverImageRefused;
use App\Engine\Sessions\Models\Concerns\Api\DriverImageRelationApi;
use App\Engine\Sessions\Resources\DriverImageResource;
use Carbon\CarbonImmutable;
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
 * @property ClearableOption<string> $owner_hash
 * @property CarbonImmutable|null $expires_at
 * @property DriverImageStatus $status
 * @property ClearableOption<string> $image_digest
 * @property ClearableOption<string> $last_used_at
 * @property ClearableOption<string> $removed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property ClearableOption<string> $name
 * @property-read Collection<int, DriverImageUse> $uses
 * @property-read int|null $uses_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> buildsOf(string $installation, string $machine, string $platform, string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> lastUsedFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> notHeld()
 * @method static \App\Engine\Domains\ModelQuery<static> notRemoved()
 * @method static \App\Engine\Domains\ModelQuery<static> published()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> winnerFor(\App\Engine\Sessions\Dto\ImageChange $change)
 * @method static \App\Engine\Domains\ModelQuery<static> withTag(string $tag)
 * @method static \App\Engine\Domains\ModelQuery<static> withTags(list<string> $tags)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutKeys(list<string> $keys)
 *
 * @mixin \Eloquent
 */
#[Table('driver_images')]
final class DriverImage extends RootModel
{
    use DriverImageRelationApi;

    /**
     * The key of the setting that holds how many builds of each image are kept.
     */
    public const string KEPT = 'engine.image_builds_kept';

    /**
     * How many are kept unless a user says otherwise: the last good build and the one before it.
     */
    public const int KEPT_DEFAULT = 2;

    /**
     * @column status \App\Engine\Sessions\Enums\DriverImageStatus
     * @column image_digest \App\Engine\Options\ClearableOption<string>
     * @column owner_hash \App\Engine\Options\ClearableOption<string>
     * @column name \App\Engine\Options\ClearableOption<string>
     * @column last_used_at \App\Engine\Options\ClearableOption<string>
     * @column removed_at \App\Engine\Options\ClearableOption<string>
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => DriverImageStatus::class,
            'generation' => 'integer',
            'expires_at' => 'immutable_datetime',
            'owner_hash' => ClearableOption::class,
            'image_digest' => ClearableOption::class,
            'name' => ClearableOption::class,
            'last_used_at' => ClearableOption::class,
            'removed_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The image after the change: a reservation made or renewed, the winner of its key once published, a use held or
     * let go, retired or stamped as removed. A change by another owner, after the reservation ran out or under an older
     * generation is refused.
     *
     * @param  ImageChange  $change
     * @return self
     *
     * @throws DriverImageRefused
     */
    public static function record(ImageChange $change): self
    {
        $current = self::query()->withTag($change->tag->get())->option();
        $winner = self::query()->winnerFor($change)->option();

        $isNew = $change->operation->is(ImageOperation::Reserve) && $current->isEmpty();

        if (! $isNew) {
            $image = self::existing($current, $change);

            return match ($change->operation) {
                ImageOperation::Reserve => $image->renew($change),
                ImageOperation::Publish => $image->publish($winner, $change),
                ImageOperation::Hold => $image->hold($change),
                ImageOperation::Release => $image->release($change),
                ImageOperation::Retire => $image->retire(),
                ImageOperation::StampRemoval => $image->stampRemoval(),
            };
        }

        $image = new self();

        $image->installation = $change->installation;
        $image->machine = $change->machine;
        $image->platform = $change->platform;

        $image->content_key = $change->key;
        $image->generation = $change->generation;
        $image->owner_hash = $change->ownerHash;
        $image->expires_at = $change->expiresAt;

        $image->status = DriverImageStatus::Reserved;
        $image->private_tag = $change->tag->get();
        $image->name = $change->name;

        $image->save();

        $image->raise(new DriverImageReserved($image->id));

        return $image;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the reservation until the change's time; only the owner who made it renews it.
     *
     * @param  ImageChange  $change
     * @return self
     *
     * @throws DriverImageRefused
     */
    public function renew(ImageChange $change): self
    {
        $this->assertOwnedBy($change);

        $this->expires_at = $change->expiresAt;

        $this->save();

        $this->raise(new DriverImageReserved($this->id));

        return $this;
    }

    /**
     * Publishes the image as the one of its key; when another won first, this one is retired and the winner given back.
     *
     * @param  Option<self>  $winner
     * @param  ImageChange  $change
     * @return self
     *
     * @throws DriverImageRefused
     */
    public function publish(Option $winner, ImageChange $change): self
    {
        $this->assertOwnedBy($change);

        foreach ($winner->filter(fn (self $published): bool => $published->isNot($this)) as $published) {
            $this->retire();

            return $published;
        }

        $this->status = DriverImageStatus::Published;

        $this->image_digest = $change->imageDigest;

        $this->last_used_at = now();

        $this->owner_hash->clear();

        $this->expires_at = null;

        $this->save();

        $this->raise(new DriverImagePublished($this->id));

        return $this;
    }

    /**
     * Holds the published image for the use until the change's time, as a build of the change's name, renewing a
     * hold the use had. Holds of other uses that ran out are deleted.
     *
     * @param  ImageChange  $change
     * @return self
     *
     * @throws DriverImageRefused
     */
    public function hold(ImageChange $change): self
    {
        $this->assertPublished($change);

        $useKey = $change->useKey->getOrThrow(DriverImageRefused::missing($change->tag->get()));

        $held = $this->firstUseOfKey($useKey);

        $this->uses()->whereNot('reservation_key', $useKey)->where('expires_at', '<', now())->delete();

        foreach ($held as $use) {
            $use->renew($change);
        }

        if ($held->isEmpty()) {
            foreach ($change->name as $name) {
                $this->name = $name;
            }

            $this->createUse($change);

            $this->last_used_at = now();

            $this->save();
        }

        $this->raise(new DriverImageHeld($this->id));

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
        $this->status = DriverImageStatus::Retired;

        $this->save();

        $this->raise(new DriverImageRetired($this->id));

        return $this;
    }

    /**
     * Records that Docker no longer holds the image's tag. The uses it had go: nobody can use it again.
     */
    public function stampRemoval(): self
    {
        $this->uses()->delete();

        $this->status = DriverImageStatus::Removed;
        $this->removed_at = now();

        $this->save();

        $this->raise(new DriverImageRemoved($this->id));

        return $this;
    }

    // ----------[ Relations ]----------

    /**
     * The holds that keep the image from removal.
     *
     * @return HasMany<DriverImageUse, $this>
     */
    public function uses(): HasMany
    {
        return $this->hasMany(DriverImageUse::class);
    }

    /**
     * The hold of one use.
     *
     * @param  string  $useKey
     * @return HasMany<DriverImageUse, $this>
     */
    public function useOfKey(string $useKey): HasMany
    {
        return $this->uses()->forKey($useKey);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the image was last used before the cutoff.
     */
    public function wasUnusedSince(CarbonImmutable $cutoff): bool
    {
        $created = $this->created_at ?? CarbonImmutable::now();
        $usedAt = $this->last_used_at->getOrElse($created->toDateTimeString());

        return CarbonImmutable::parse($usedAt)->lessThanOrEqualTo($cutoff);
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): DriverImageResource
    {
        return DriverImageResource::from($this);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change by another owner, under an older generation, or after the reservation ran out.
     *
     * @param  ImageChange  $change
     *
     * @throws DriverImageRefused
     */
    private function assertOwnedBy(ImageChange $change): void
    {
        if (! $this->owner_hash->isSameAs($change->ownerHash)) {
            throw DriverImageRefused::notOwner($this->private_tag);
        }

        if ($this->generation !== $change->generation) {
            throw DriverImageRefused::staleGeneration($this->private_tag);
        }

        if ($this->expires_at === null || $this->expires_at->isPast()) {
            throw DriverImageRefused::expired($this->private_tag);
        }
    }

    /**
     * Refuses a hold on an image that is not published.
     *
     * @param  ImageChange  $change
     *
     * @throws DriverImageRefused
     */
    private function assertPublished(ImageChange $change): void
    {
        if ($this->status->isNot(DriverImageStatus::Published)) {
            throw DriverImageRefused::missing($change->tag->get());
        }
    }

    // ----------[ Internals ]----------

    /**
     * The image of the change's tag; refused when the inventory holds none.
     *
     * @param  Option<self>  $current
     * @param  ImageChange  $change
     * @return self
     *
     * @throws DriverImageRefused
     */
    private static function existing(Option $current, ImageChange $change): self
    {
        return $current->getOrThrow(DriverImageRefused::missing($change->tag->get()));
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
     * Limits the images to those of the private tags.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $tags
     */
    #[Scope]
    protected function withTags(Builder $query, array $tags): void
    {
        $query->whereIn('private_tag', $tags);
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
        $query->published()->where('installation', $change->installation)
            ->where('machine', $change->machine)
            ->where('platform', $change->platform)
            ->where('content_key', $change->key);
    }

    /**
     * Limits the images to those whose tag Docker may still hold.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notRemoved(Builder $query): void
    {
        $query->where('status', '!=', DriverImageStatus::Removed);
    }

    /**
     * Limits the images to those starts may take.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', DriverImageStatus::Published);
    }

    /**
     * Limits the images to those no start holds and no worker still builds.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function notHeld(Builder $query): void
    {
        $now = CarbonImmutable::now();

        $query
            ->where(
                static fn (Builder $built): Builder => $built->whereNull('expires_at')->orWhere(
                    'expires_at',
                    '<',
                    $now,
                ),
            )
            ->whereDoesntHave('uses', static fn (Builder $uses): Builder => $uses->where('expires_at', '>', $now));
    }

    /**
     * Orders the images by when they were last used, the newest first; one that was never used counts from when it was
     * reserved.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastUsedFirst(Builder $query): void
    {
        $query->orderByRaw('coalesce(last_used_at, created_at) desc')->orderByDesc('id');
    }

    /**
     * Limits the images to the published builds of one image on an installation's machine and platform.
     *
     * @param  Builder<self>  $query
     * @param  string  $installation
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $name
     */
    #[Scope]
    protected function buildsOf(
        Builder $query,
        string $installation,
        string $machine,
        string $platform,
        string $name,
    ): void {
        $query->published()->where('installation', $installation)
            ->where('machine', $machine)
            ->where('platform', $platform)
            ->where('name', $name);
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

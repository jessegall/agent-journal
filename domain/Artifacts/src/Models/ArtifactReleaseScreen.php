<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Resources\ArtifactReleaseScreenResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * One frozen file of a copy.
 *
 * @property string $id
 * @property string $release_id
 * @property int $position
 * @property string $caption
 * @property int $width
 * @property int $height
 * @property int $length
 * @property string $digest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forRelease(string $releaseId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('artifact_release_screens')]
final class ArtifactReleaseScreen extends RootModel
{

    // ----------[ Constructors ]----------

    /**
     * Stores the screen for the release.
     */
    public static function create(string $releaseId, ReleaseScreen $screen): self
    {
        $stored = new self();

        $stored->release_id = $releaseId;
        $stored->position = $screen->position;
        $stored->caption = $screen->caption;
        $stored->width = $screen->width;
        $stored->height = $screen->height;
        $stored->length = $screen->length;
        $stored->digest = $screen->digest;

        $stored->save();

        return $stored;
    }

    // ----------[ Getters ]----------

    /**
     * The frozen files of the copy in their order.
     *
     * @param  string  $releaseId
     * @return list<ReleaseScreen>
     */
    public static function screensOf(string $releaseId): array
    {
        return self::query()->forRelease($releaseId)->get()
            ->map(static fn (self $screen): ReleaseScreen => new ReleaseScreen(
                $screen->position,
                $screen->caption,
                $screen->width,
                $screen->height,
                $screen->length,
                $screen->digest,
            ))
            ->values()
            ->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ArtifactReleaseScreenResource
    {
        return ArtifactReleaseScreenResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the screens to those of the copy, in their order.
     *
     * @param  Builder<self>  $query
     * @param  string  $releaseId
     */
    #[Scope]
    protected function forRelease(Builder $query, string $releaseId): void
    {
        $query->where('release_id', $releaseId)->orderBy('position');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Artifacts\Models;

use App\Engine\Domains\RootModel;
use Domain\Artifacts\Data\ReleaseLabelsData;
use Domain\Artifacts\Dto\ReleaseScreen;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Resources\ArtifactReleaseScreenResource;
use Domain\Artifacts\Support\ReleaseLabel;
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

    /**
     * Writes the captions on the files of the copy; refused when there is not one for each file.
     *
     * @param  ArtifactRelease  $release
     * @param  ReleaseLabelsData  $labels
     * @return void
     */
    public static function recaptionAll(ArtifactRelease $release, ReleaseLabelsData $labels): void
    {
        $screens = self::query()->forRelease($release->id)->get()->values();

        if (! $labels->captionsAll($screens->count())) {
            throw LinkRefused::reviewAgain();
        }

        foreach ($screens as $at => $screen) {
            $screen->recaption($labels, $at);
        }
    }

    // ----------[ Mutations ]----------

    /**
     * @param  ReleaseLabelsData  $labels
     * @param  int  $at  the place of this file among those of the copy
     * @return void
     */
    public function recaption(ReleaseLabelsData $labels, int $at): void
    {
        $caption = $labels->captions[$at];

        self::assertPlain($caption);

        $this->caption = $caption;

        $this->save();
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

    // ----------[ Asserts ]----------

    /**
     * Refuses a caption that is not plain words.
     */
    private static function assertPlain(string $caption): void
    {
        if (! ReleaseLabel::isPlain($caption)) {
            throw LinkRefused::label();
        }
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

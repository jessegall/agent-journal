<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\UserPermissions;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Artifacts\Events\ArtifactScreenEvent;
use Domain\Artifacts\Events\ArtifactVersionEvent;
use Domain\Artifacts\Http\Data\ArtifactPreviewData;
use Domain\Artifacts\Http\Data\ArtifactPreviewPageData;
use Domain\Artifacts\Http\Requests\ArtifactPreviewsRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\ArtifactLimits;
use Inertia\LiveProp;
use Override;

/**
 * Gives the screens that the open artifact cards of a tab show, each live by itself.
 *
 * @implements PageResolver<array<string, LiveProp>>
 */
final readonly class ArtifactPreviewsResolver implements PageResolver
{
    /**
     * What stands between the id of an artifact and the number of the first screen in a key.
     */
    private const string SEPARATOR = '_';

    public function __construct(
        private ArtifactPreviewsRequest $request,
        private ArtifactReader $reader,
        private CurrentActor $current,
        private UserPermissions $permissions,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): array
    {
        $previews = [];

        foreach ($this->request->previewKeys() as $key) {
            [$artifactId, $first] = $this->partsOf($key);

            $previews[$key] = DataResolver::liveReadInRecord(
                fn (): Option => $this->pageOf($artifactId, $first),
                [ArtifactScreenEvent::class, ArtifactVersionEvent::class],
                RecordReference::to(Artifact::class, $artifactId),
            );
        }

        return $previews;
    }

    /**
     * The id of the artifact and the number of the first screen a key names.
     *
     * @param  string  $key
     * @return array{string, int}
     */
    private function partsOf(string $key): array
    {
        [$artifactId, $first] = array_pad(explode(self::SEPARATOR, $key, 2), 2, '1');

        return [$artifactId, max(1, (int) $first)];
    }

    /**
     * The screens of the newest version from the first one on; none for an artifact the viewer may not read.
     *
     * @param  string  $artifactId
     * @param  int  $first
     * @return Option<ArtifactPreviewPageData>
     */
    private function pageOf(string $artifactId, int $first): Option
    {
        return $this->current->acting()
            ->flatMap($this->readableBy(?, $artifactId))
            ->flatMap($this->screensFrom(?, $first));
    }

    /**
     * The artifact of the id; none when it is gone or the viewer may not read it.
     *
     * @param  Actor  $viewer
     * @param  string  $artifactId
     * @return Option<Artifact>
     */
    private function readableBy(Actor $viewer, string $artifactId): Option
    {
        $artifacts = Artifact::query()->whereKey($artifactId);

        $this->permissions->limitToViewer($artifacts, Artifact::class, $viewer);

        return $artifacts->option();
    }

    /**
     * @param  Artifact  $artifact
     * @param  int  $first
     * @return Option<ArtifactPreviewPageData>
     */
    private function screensFrom(Artifact $artifact, int $first): Option
    {
        foreach ($artifact->versionNumbered($artifact->version) as $version) {
            return new Some($this->previewsOf($artifact, $version, $first));
        }

        return new None();
    }

    /**
     * A page of previews of the version, from the screen with that number.
     */
    private function previewsOf(Artifact $artifact, ArtifactVersion $version, int $first): ArtifactPreviewPageData
    {
        $total = ArtifactScreen::query()->forVersion($version->id)->reorder()->count();

        $screens = ArtifactScreen::query()->forVersion($version->id)->offset($first - 1)
            ->limit(ArtifactLimits::PREVIEW_LIMIT)->get()->values();

        $previews = [];

        $inProgress = $this->reader->inProgressLineOf($artifact, $version->number);

        foreach ($screens as $index => $screen) {
            $shown = $this->reader->shownScreenOf($artifact, $screen, $inProgress);
            $href = $this->reader->screenHref($artifact, $version->number, $first + $index);

            $previews[] = ArtifactPreviewData::from([
                'title' => $shown->title,
                'frame' => $shown->frame,
                'line' => $shown->line,
                'href' => $href,
                'inProgress' => $shown->inProgress,
            ]);
        }

        return ArtifactPreviewPageData::from([
            'total' => $total,
            'screens' => $previews,
        ]);
    }
}

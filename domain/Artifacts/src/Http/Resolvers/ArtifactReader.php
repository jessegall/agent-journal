<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Artifacts\Http\Data\ScreenFrameData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Routing\UrlGenerator;

/**
 * Reads what the page of an artifact shows of the version it stands at.
 */
final readonly class ArtifactReader
{
    public function __construct(private ActorResolver $actors, private UrlGenerator $urls) {}

    /**
     * The line that says who made the version; none for an artifact without one.
     *
     * @param  Artifact  $artifact
     * @return Option<string>
     */
    public function madeByOf(Artifact $artifact): Option
    {
        return $artifact->versionNumbered($artifact->version)->map(fn (ArtifactVersion $version): string => __(
            'artifacts.page.made_by',
            [
                'name' => $this->nameOf($version->actor_id),
                'version' => $version->number,
            ],
        ));
    }

    /**
     * The frame of the first screen of the version; none for an artifact without one.
     *
     * @param  Artifact  $artifact
     * @return Option<ScreenFrameData>
     */
    public function frameOf(Artifact $artifact): Option
    {
        return $artifact->versionNumbered($artifact->version)
            ->flatMap(static fn (ArtifactVersion $version): Option => ArtifactScreen::query()
                ->forVersion($version->id)->option())
            ->map(fn (ArtifactScreen $screen): ScreenFrameData => new ScreenFrameData(
                $this->urls->route('artifacts.screens.show', $screen->id, absolute: false),
                $screen->title,
                $screen->width,
                $this->heightOf($screen),
            ));
    }

    /**
     * The height of the frame of the screen; none for a report, whose screen has none.
     *
     * @param  ArtifactScreen  $screen
     * @return Option<int>
     */
    private function heightOf(ArtifactScreen $screen): Option
    {
        return Option::when($screen->height > 0, static fn (): int => $screen->height);
    }

    /**
     * The name the actor goes by, or that it is gone.
     */
    private function nameOf(string $actorId): string
    {
        return $this->actors->findActor($actorId)
            ->map(static fn (Actor $actor): string => $actor->name())
            ->getOrElse(__('artifacts.page.gone'));
    }
}

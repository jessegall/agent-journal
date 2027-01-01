<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Authorization\Authorize;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Data\PlayData;
use Domain\Artifacts\Http\Data\PlayLinkData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Domain\Artifacts\Support\PlayBrowser;
use Domain\Artifacts\Support\PlayDoor;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;

/**
 * Reads the Play button of the shown version of an artifact for the person and browser that look at it.
 */
final readonly class PlayReader
{
    public function __construct(
        private Gate $gate,
        private CurrentActor $viewer,
        private Request $request,
        private PlayBrowser $browser,
        private PlayDoor $door,
        private UrlGenerator $urls,
        private ArtifactReader $reader,
    ) {}

    /**
     * Where the design is played; none for a design system, a version with nothing to play, whoever may not play,
     * a browser that may not and a journal without a door.
     *
     * @param  Artifact  $artifact
     * @param  list<ArtifactScreen>  $screens  the screens of the shown version in their order
     * @param  Option<ArtifactVersion>  $version  the version that is shown
     * @return Option<PlayData>
     */
    public function of(Artifact $artifact, array $screens, Option $version = new None()): Option
    {
        $hasSomethingToPlay = $version->map(static fn (ArtifactVersion $shown): bool => $shown->isInteractive())
            ->getOrElse(false);

        if (! $hasSomethingToPlay) {
            return new None();
        }

        return $this->playOf($artifact, $screens, $version);
    }

    /**
     * Why a person who may play the shown version has no Play button here, in a few words; none when they have one, when
     * there is nothing to play and when Play is set off.
     *
     * @param  Artifact  $artifact
     * @param  Option<ArtifactVersion>  $version  the version that is shown
     * @return Option<string>
     */
    public function blockedBy(Artifact $artifact, Option $version = new None()): Option
    {
        $hasSomethingToPlay = $version->map(static fn (ArtifactVersion $shown): bool => $shown->isInteractive())
            ->getOrElse(false);

        if (! $hasSomethingToPlay || ! $this->mayBePlayed($artifact) || $this->door->isOff()) {
            return new None();
        }

        if (! $this->browser->mayPlay((string) $this->request->header('Sec-CH-UA'))) {
            return new Some(__('artifacts.play.browser'));
        }

        $door = $this->door->of($this->request->getSchemeAndHttpHost());

        return Option::when(! $door->isDefined(), static fn (): string => __('artifacts.play.address'));
    }

    /**
     * Where the newest version of an artifact a design links to is played; none for one the person may not see or play.
     *
     * @param  Artifact  $artifact
     * @return Option<PlayData>
     */
    public function linkedTo(Artifact $artifact): Option
    {
        if (! $this->gate->forUser($this->viewer->actor())->allows(Authorize::Read, $artifact)) {
            return new None();
        }

        return $artifact->versionNumbered($artifact->version)->flatMap(
            fn (ArtifactVersion $version): Option => $this->playOf($artifact, $version->screens(), new Some($version)),
        );
    }

    /**
     * @param  Artifact  $artifact
     * @param  list<ArtifactScreen>  $screens
     * @param  Option<ArtifactVersion>  $version
     * @return Option<PlayData>
     */
    private function playOf(Artifact $artifact, array $screens, Option $version = new None()): Option
    {
        if (! $this->mayBePlayed($artifact)) {
            return new None();
        }

        if (! $this->browser->mayPlay((string) $this->request->header('Sec-CH-UA'))) {
            return new None();
        }

        foreach ($this->door->of($this->request->getSchemeAndHttpHost()) as $door) {
            $askHref = $this->urls->route('artifacts.play.ask', $artifact->id);
            $links = $this->linksTo($artifact, $screens, $version);
            $followHref = $this->urls->route('artifacts.play.follow', $artifact->id);

            return new Some(new PlayData($askHref, "{$door}/play", $links, $followHref));
        }

        return new None();
    }

    /**
     * Whether the artifact is one with screens that the person may use.
     */
    private function mayBePlayed(Artifact $artifact): bool
    {
        return $artifact->type->isNot(ArtifactType::System)
            && $this->gate->forUser($this->viewer->actor())->allows('use', $artifact);
    }

    /**
     * The page of each screen of the version, by its name.
     *
     * @param  Artifact  $artifact
     * @param  list<ArtifactScreen>  $screens
     * @param  Option<ArtifactVersion>  $version
     * @return list<PlayLinkData>
     */
    private function linksTo(Artifact $artifact, array $screens, Option $version = new None()): array
    {
        $number = $version->map(static fn (ArtifactVersion $shown): int => $shown->number)->getOrElse($artifact->version);
        $links = [];

        foreach ($screens as $at => $screen) {
            $href = $this->reader->screenHref($artifact, $number, $at + 1);

            $links[] = new PlayLinkData($screen->name, $href);
        }

        return $links;
    }
}

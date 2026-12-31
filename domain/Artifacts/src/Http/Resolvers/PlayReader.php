<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Http\Data\PlayData;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\PlayBrowser;
use Domain\Artifacts\Support\PlayDoor;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Illuminate\Routing\UrlGenerator;

/**
 * Reads the Play button of an artifact for the person and browser that look at it.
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
    ) {}

    /**
     * Where the design is played; none for a design system, an artifact without a version, whoever may not play,
     * a browser that may not and a journal without a door.
     *
     * @param  Artifact  $artifact
     * @return Option<PlayData>
     */
    public function of(Artifact $artifact): Option
    {
        $isPlayable = ! $artifact->type->is(ArtifactType::System) && $artifact->version > 0;

        if (! $isPlayable || ! $this->gate->forUser($this->viewer->actor())->allows('use', $artifact)) {
            return new None();
        }

        if (! $this->browser->mayPlay((string) $this->request->header('Sec-CH-UA'))) {
            return new None();
        }

        foreach ($this->door->of($this->request->getSchemeAndHttpHost()) as $door) {
            return new Some(new PlayData($this->urls->route('artifacts.play.ask', $artifact->id), "{$door}/play"));
        }

        return new None();
    }
}

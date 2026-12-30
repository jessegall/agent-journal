<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Artifacts\Http\Requests\ShowReleaseScreenRequest;
use Domain\Artifacts\Http\ScreenAnswer;
use Domain\Artifacts\Http\ScreenLine;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Support\Str;

/**
 * Gives a file of a copy under review to a frame of the journal whose viewer started that review, behind the wall of
 * the screens.
 */
final readonly class ShowReleaseScreenController
{
    public function __construct(private CurrentActor $current, private Gate $gate, private ReleaseDisk $disk) {}

    public function __invoke(ShowReleaseScreenRequest $request): ScreenAnswer
    {
        foreach ($this->current->acting() as $viewer) {
            if (! $request->isFramedByJournal() || ! $this->isReviewer($viewer, $request->releaseId())) {
                break;
            }

            foreach ($this->disk->read($request->releaseId(), $request->position()) as $bytes) {
                return new ScreenAnswer($bytes);
            }
        }

        return ScreenLine::Refused->answer();
    }

    private function isReviewer(Actor $viewer, string $releaseId): bool
    {
        if (! Str::isUlid($releaseId)) {
            return false;
        }

        $release = ArtifactRelease::query()->whereKey($releaseId)
            ->where('reviewer_actor_id', $viewer->actorId())->first();

        if ($release === null) {
            return false;
        }

        $artifact = Artifact::query()->findOrFail($release->artifact_id);

        return $this->gate->forUser($viewer)->allows('use', $artifact);
    }
}

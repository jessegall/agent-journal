<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use Domain\Artifacts\Http\Requests\ReleaseFileRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactRelease;
use Domain\Artifacts\Support\ReleaseDisk;
use Illuminate\Http\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Gives the reviewer the exact bytes of one file of their copy, as plain text that nothing runs.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class ShowReleaseFileController
{
    public function __construct(private CurrentActor $viewer, private ReleaseDisk $disk) {}

    public function __invoke(ReleaseFileRequest $request, string $artifact, string $release, int $position): Response
    {
        $isMine = ArtifactRelease::query()->forArtifact($artifact)->whereKey($release)
            ->where('reviewer_actor_id', $this->viewer->actor()->actorId())->exists();

        $read = $isMine ? $this->disk->read($release, $position) : new None();

        foreach ($read as $bytes) {
            return new Response($bytes, headers: [
                'Content-Type' => 'text/plain; charset=utf-8',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ]);
        }

        throw new NotFoundHttpException();
    }
}

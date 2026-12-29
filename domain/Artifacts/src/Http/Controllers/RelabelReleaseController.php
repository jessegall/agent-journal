<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\RelabelArtifactRelease\RelabelArtifactReleaseCommand;
use Domain\Artifacts\Data\ReleaseLabelsData;
use Domain\Artifacts\Http\Requests\RelabelReleaseRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Saves the title and captions of a copy under review.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class RelabelReleaseController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(RelabelReleaseRequest $request, string $artifact, string $release): RedirectResponse
    {
        $this->commands->dispatch(new RelabelArtifactReleaseCommand(
            $artifact,
            $release,
            ReleaseLabelsData::from($request->validated()),
        ));

        return $this->responder->back();
    }
}

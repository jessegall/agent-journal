<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\PreviewArtifactRelease\PreviewArtifactReleaseCommand;
use Domain\Artifacts\Http\Requests\PreviewReleaseRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Lets a person open a copy in a tab of its own, to see it play.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class PreviewReleaseController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(PreviewReleaseRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new PreviewArtifactReleaseCommand(
            $request->recordId(),
            $request->string('releaseId')->value(),
            $request->string('previewDigest')->value(),
        ));

        return $this->responder->back();
    }
}

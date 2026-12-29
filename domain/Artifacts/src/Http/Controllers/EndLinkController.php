<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\EndArtifactLink\EndArtifactLinkCommand;
use Domain\Artifacts\Http\Requests\EndLinkRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Ends the link of an artifact.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class EndLinkController
{
    public const string ANSWER = 'artifactLinkEnd';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(EndLinkRequest $request): RedirectResponse
    {
        $ended = $this->commands->dispatch(new EndArtifactLinkCommand(
            $request->recordId(),
            $request->integer('generation'),
        ));

        return $this->responder->backWithValue(self::ANSWER, $ended);
    }
}

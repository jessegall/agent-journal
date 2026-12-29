<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\IssueArtifactLink\IssueArtifactLinkCommand;
use Domain\Artifacts\Http\Requests\IssueLinkRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Gives an artifact its link, or replaces it.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class IssueLinkController
{
    public const string ANSWER = 'artifactLink';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(IssueLinkRequest $request): RedirectResponse
    {
        $receipt = $this->commands->dispatch(new IssueArtifactLinkCommand($request->recordId(), $request->issue()));

        return $this->responder->backWithValue(self::ANSWER, $receipt);
    }
}

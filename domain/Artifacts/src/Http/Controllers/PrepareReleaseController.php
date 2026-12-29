<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Http\Responses\PageActionResponder;
use Domain\Artifacts\Commands\PrepareArtifactRelease\PrepareArtifactReleaseCommand;
use Domain\Artifacts\Http\Requests\PrepareReleaseRequest;
use Domain\Artifacts\Models\Artifact;
use Illuminate\Http\RedirectResponse;

/**
 * Starts the frozen copy a person reviews before sharing.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class PrepareReleaseController
{
    public const string ANSWER = 'release';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    public function __invoke(PrepareReleaseRequest $request): RedirectResponse
    {
        $release = $this->commands->dispatch(new PrepareArtifactReleaseCommand(
            $request->recordId(),
            $request->integer('version'),
            Option::fromValue($request->validated('replaces')),
        ));

        return $this->responder->backWithValue(self::ANSWER, $release->id);
    }
}

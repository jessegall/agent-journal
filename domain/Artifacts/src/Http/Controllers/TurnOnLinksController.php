<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\OwnerCheck;
use Domain\Artifacts\Exceptions\LinkRefused;
use Domain\Artifacts\Http\Requests\TurnOnLinksRequest;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactLink;
use Domain\Artifacts\Support\ArtifactLinkLeaseKeeper;
use Illuminate\Http\RedirectResponse;

/**
 * Turns links on for the journal, and opens them at its address at once.
 */
#[Policy(Artifact::class, Authorize::Use)]
final readonly class TurnOnLinksController
{
    public function __construct(
        private CommandBus $commands,
        private OwnerCheck $owner,
        private ArtifactLinkLeaseKeeper $lease,
        private PageActionResponder $responder,
    ) {}

    public function __invoke(TurnOnLinksRequest $request): RedirectResponse
    {
        if (! $this->owner->passes()) {
            throw LinkRefused::ownerOnly();
        }

        $this->commands->dispatch(new UpdateSettingCommand(ArtifactLink::ON_SETTING, true));

        $this->lease->run();

        return $this->responder->back();
    }
}

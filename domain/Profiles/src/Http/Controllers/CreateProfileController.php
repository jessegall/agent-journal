<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Http\Requests\CreateProfileRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the profile the page's creation form describes, and goes back to the page.
 */
final readonly class CreateProfileController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the profile and goes back with a notice.
     */
    public function __invoke(CreateProfileRequest $request): RedirectResponse
    {
        $authenticatedActorId = $this->current->actor()->getKey();
        $this->commands->dispatch(new CreateProfileCommand($authenticatedActorId, $request->profile()));

        return $this->responder->backWithNotice('Profile created.');
    }
}

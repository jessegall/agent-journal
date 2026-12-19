<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Http\Requests\ProfileFormRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the profile the page's creation form describes, and goes back to the page.
 */
final readonly class CreateProfileController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the profile and goes back with a notice, or with what was refused.
     */
    public function __invoke(ProfileFormRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new CreateProfileCommand($request->profile()));

        return $this->responder->backWithNotice(__('profiles.controllers.create.invoke.back_with_notice'));
    }
}

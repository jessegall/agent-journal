<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Http\Requests\NewProfileRequest;
use Illuminate\Http\RedirectResponse;

/**
 * The Create of a new profile's page: makes the profile and opens its own page.
 */
final readonly class CreateProfileController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the profile and goes to its page with a notice, or back with what was refused.
     */
    public function __invoke(NewProfileRequest $request): RedirectResponse
    {
        $profile = $this->commands->dispatch(new CreateProfileCommand($request->profile()));
        $address = route('profiles.show', $profile->id);

        return $this->responder->redirectWithNotice($address, __('profiles.controllers.create.notice'));
    }
}

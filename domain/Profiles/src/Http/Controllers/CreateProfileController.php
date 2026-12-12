<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Http\Requests\ProfileFormRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Creates the profile the page's creation form describes, and goes back to the page.
 */
final readonly class CreateProfileController
{
    /**
     * The form field a refused folder shows under.
     */
    private const string FOLDERS_FIELD = 'folders';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Creates the profile and goes back with a notice, or with what was refused.
     */
    public function __invoke(ProfileFormRequest $request): RedirectResponse
    {
        try {
            $this->commands->dispatch(new CreateProfileCommand($request->profile()));
        } catch (ProfileRefused $refused) {
            return $this->responder->backWithError(self::FOLDERS_FIELD, $refused->getMessage());
        }

        return $this->responder->backWithNotice('Profile created.');
    }
}

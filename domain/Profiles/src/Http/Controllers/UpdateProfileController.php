<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Http\Requests\ProfileFormRequest;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Changes a profile to its filled form; its agents follow at their next tool.
 */
final readonly class UpdateProfileController
{
    /**
     * The form field a refused folder shows under.
     */
    private const string FOLDERS_FIELD = 'folders';

    private const string DONE = 'Profile saved.';

    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Changes the profile and goes back with a notice, or with what was refused.
     */
    public function __invoke(ProfileRequest $profile, ProfileFormRequest $form): RedirectResponse
    {
        try {
            $this->commands->dispatch(new UpdateProfileCommand($profile->recordId(), $form->changes()));
        } catch (ProfileRefused $refused) {
            return $this->responder->backWithError(self::FOLDERS_FIELD, $refused->getMessage());
        }

        return $this->responder->backWithNotice(self::DONE);
    }
}

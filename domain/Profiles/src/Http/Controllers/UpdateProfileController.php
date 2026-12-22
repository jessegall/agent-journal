<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Http\Requests\ProfileChangeRequest;
use Domain\Profiles\Http\Requests\ProfileRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Saves one change made in place on a profile's page; its agents follow at their next tool.
 */
final readonly class UpdateProfileController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Changes the profile and goes back, or back with what was refused.
     */
    public function __invoke(ProfileRequest $profile, ProfileChangeRequest $change): RedirectResponse
    {
        $this->commands->dispatch(new UpdateProfileCommand($profile->recordId(), $change->changes()));

        return $this->responder->back();
    }
}

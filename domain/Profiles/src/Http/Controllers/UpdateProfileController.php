<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Option;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Http\Requests\ProfileChangeRequest;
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
    public function __invoke(ProfileChangeRequest $request): RedirectResponse
    {
        $add = Option::fromValue($request->input('addSkill'));
        $remove = Option::fromValue($request->input('removeSkill'));
        $command = new UpdateProfileCommand($request->recordId(), $request->changes(), addSkill: $add, removeSkill: $remove);

        $this->commands->dispatch($command);

        return $this->responder->back();
    }
}

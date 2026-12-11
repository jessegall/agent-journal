<?php

declare(strict_types=1);

namespace Domain\Profiles\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Profiles\Http\Requests\UpdateProfileRequest;
use Domain\Profiles\ProfilesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Edit action of a profile's reader.
 */
final readonly class UpdateProfileController
{
    public function __construct(
        private ProfilesStore $profiles,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Saves the profile as the request asks and goes back to the page, saying it is saved.
     */
    public function __invoke(UpdateProfileRequest $request): RedirectResponse
    {
        $updated = $this->profiles->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->savedNotice());
    }
}

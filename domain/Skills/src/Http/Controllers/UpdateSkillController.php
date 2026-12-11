<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Skills\Http\Requests\UpdateSkillRequest;
use Domain\Skills\SkillsStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Make required and Make optional actions of a skill's reader.
 */
final readonly class UpdateSkillController
{
    public function __construct(
        private SkillsStore $skills,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Makes the skill required or optional as the request asks and goes back to the page, saying which it is.
     */
    public function __invoke(UpdateSkillRequest $request): RedirectResponse
    {
        $updated = $this->skills->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->requiredNotice());
    }
}

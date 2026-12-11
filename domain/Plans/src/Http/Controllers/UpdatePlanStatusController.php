<?php

declare(strict_types=1);

namespace Domain\Plans\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Plans\Http\Requests\UpdatePlanStatusRequest;
use Domain\Plans\PlansStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Start, Finish and Cancel actions of a plan's reader.
 */
final readonly class UpdatePlanStatusController
{
    public function __construct(
        private PlansStore $plans,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Moves the plan to the status the request names and goes back to the page, saying where the plan stands.
     */
    public function __invoke(UpdatePlanStatusRequest $request): RedirectResponse
    {
        $updated = $this->plans->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->statusNotice());
    }
}

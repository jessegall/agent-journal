<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Rules\Http\Requests\UpdateRuleStatusRequest;
use Domain\Rules\RulesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Approve and Deny actions of a rule's reader.
 */
final readonly class UpdateRuleStatusController
{
    public function __construct(
        private RulesStore $rules,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Moves the rule to the status the request names and goes back to the page, saying where the rule stands.
     */
    public function __invoke(UpdateRuleStatusRequest $request): RedirectResponse
    {
        $updated = $this->rules->update($this->current->actor(), $request->recordId(), $request->update());

        return $this->responder->backWithNotice($updated->statusNotice());
    }
}

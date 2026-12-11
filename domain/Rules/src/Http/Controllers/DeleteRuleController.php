<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Responses\PageActionResponder;
use Domain\Rules\Http\Requests\RuleRequest;
use Domain\Rules\RulesStore;
use Illuminate\Http\RedirectResponse;

/**
 * The Remove action of a rule's reader.
 */
final readonly class DeleteRuleController
{
    public function __construct(
        private RulesStore $rules,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Removes the rule and goes to the rules list, saying it is gone.
     */
    public function __invoke(RuleRequest $request): RedirectResponse
    {
        $removed = $request->record()->asResource();
        $this->rules->delete($this->current->actor(), $removed->id);
        $list = route('rules.index');

        return $this->responder->toWithNotice($list, $removed->removedNotice());
    }
}

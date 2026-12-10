<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Requests\CreateRuleRequest;
use Domain\Rules\RulesStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Creates a rule as the current actor from the page's creation dialog.
 */
final readonly class CreateRuleController
{
    public function __construct(
        private RulesStore $rules,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the rule and goes back to the page.
     */
    public function __invoke(CreateRuleRequest $request): RedirectResponse
    {
        $data = new CreateRuleData($request->text());
        $this->rules->create($this->current->actor(), $data);

        return $this->redirect->back();
    }
}

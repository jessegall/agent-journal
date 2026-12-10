<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Requests\CreateRuleRequest;
use Domain\Rules\RulesStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Creates a rule as the current actor from the page's creation dialog.
 */
final readonly class CreateRuleController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private RulesStore $rules,
        private CurrentActor $current,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Creates the rule and goes back to the page.
     */
    public function __invoke(CreateRuleRequest $request): RedirectResponse
    {
        $data = new CreateRuleData($request->text());
        $created = $this->rules->create($this->current->actor(), $data);
        $this->inertia->flash(self::NOTICE, $created->createdNotice());

        return $this->redirect->back();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Rules\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Http\Requests\CreateRuleRequest;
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
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Creates the rule and goes back to the page.
     */
    public function __invoke(CreateRuleRequest $request): RedirectResponse
    {
        $data = CreateRuleData::from(['text' => $request->text()]);
        $created = $this->commands->dispatch(new CreateRuleCommand($this->current->actor()->getKey(), $data));
        $this->inertia->flash(self::NOTICE, $created->createdNotice());

        return $this->redirect->back();
    }
}

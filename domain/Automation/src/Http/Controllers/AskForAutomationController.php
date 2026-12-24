<?php

declare(strict_types=1);

namespace Domain\Automation\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Automation\Commands\AskForAutomation\AskForAutomationCommand;
use Domain\Automation\Http\Requests\AskForAutomationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Gives the wish of the user to the agent of a chat, and opens the draft the agent fills in.
 */
final readonly class AskForAutomationController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Opens the page of the new draft.
     */
    public function __invoke(AskForAutomationRequest $request): RedirectResponse
    {
        $draft = $this->commands->dispatch(new AskForAutomationCommand($request->wish()));

        return $this->redirect->route('automation_drafts.show', ['draft' => $draft->id]);
    }
}

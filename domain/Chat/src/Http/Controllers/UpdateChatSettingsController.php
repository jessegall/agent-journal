<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\LetSubagentsReadOutside\LetSubagentsReadOutsideCommand;
use Domain\Chat\Commands\NotifyWhenBehind\NotifyWhenBehindCommand;
use Domain\Chat\Http\Requests\UpdateChatSettingsRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Changes the settings of a chat, for a user who may write in it.
 */
final readonly class UpdateChatSettingsController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Changes the settings that were sent and goes back.
     */
    public function __invoke(UpdateChatSettingsRequest $request): RedirectResponse
    {
        foreach ($request->letsSubagentsReadOutside() as $isAllowed) {
            $this->commands->dispatch(new LetSubagentsReadOutsideCommand($request->recordId(), $isAllowed));
        }

        foreach ($request->notifiesWhenBehind() as $isNotified) {
            $this->commands->dispatch(new NotifyWhenBehindCommand($request->recordId(), $isNotified));
        }

        return $this->redirect->back();
    }
}

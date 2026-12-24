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
        $chatId = $request->recordId();

        if ($request->changesReach()) {
            $this->commands->dispatch(
                new LetSubagentsReadOutsideCommand($chatId, $request->letsSubagentsReadOutside()),
            );
        }

        if ($request->changesNotices()) {
            $this->commands->dispatch(new NotifyWhenBehindCommand($chatId, $request->notifiesWhenBehind()));
        }

        return $this->redirect->back();
    }
}

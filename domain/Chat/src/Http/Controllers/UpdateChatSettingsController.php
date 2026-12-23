<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Engine\Bus\CommandBus;
use Domain\Chat\Commands\LetSubagentsReadOutside\LetSubagentsReadOutsideCommand;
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
     * Changes the setting and goes back.
     */
    public function __invoke(UpdateChatSettingsRequest $request): RedirectResponse
    {
        $this->commands->dispatch(
            new LetSubagentsReadOutsideCommand($request->recordId(), $request->letsSubagentsReadOutside()),
        );

        return $this->redirect->back();
    }
}

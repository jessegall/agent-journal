<?php

declare(strict_types=1);

namespace Domain\Scripts\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Scripts\Commands\DeleteActorScriptStoreValues\DeleteActorScriptStoreValuesCommand;
use Domain\Scripts\Http\Requests\SettingStoreClearRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Clears what scripts keep for the signed-in user, and goes back to the Store panel of the settings.
 */
final readonly class ClearUserStoreController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private CurrentActor $current,
    ) {}

    /**
     * Clears the store of the signed-in user.
     */
    public function __invoke(SettingStoreClearRequest $request): RedirectResponse
    {
        $actorId = $this->current->actor()->actorId();

        $this->commands->dispatch(new DeleteActorScriptStoreValuesCommand($actorId));

        return $this->responder->backWithNotice(__('scripts.controllers.clear_user_store.done'));
    }
}

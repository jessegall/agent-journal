<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Requests\SettingRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The Save of one setting on the settings page.
 */
final readonly class UpdateSettingController
{
    /**
     * The notice a saved setting shows.
     */
    private const string SAVED = 'Setting saved.';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private PageActionResponder $responder,
    ) {}

    /**
     * Gives the setting its new value and goes back to the page; a value of the wrong type comes back under the field.
     */
    public function __invoke(SettingRequest $request): RedirectResponse
    {
        $actorId = $this->current->actor()->getKey();

        $this->commands->dispatch(new UpdateSettingCommand($request->key(), $request->value()));

        return $this->responder->backWithNotice(self::SAVED);
    }
}

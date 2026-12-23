<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use App\Http\Requests\UpdateSettingRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The save of one setting on the settings page, which its row shows as saved.
 */
final readonly class UpdateSettingController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Gives the setting its new value and goes back to the page; a value of the wrong type comes back under the field.
     */
    public function __invoke(UpdateSettingRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new UpdateSettingCommand($request->key(), $request->value()));

        return $this->responder->back();
    }
}

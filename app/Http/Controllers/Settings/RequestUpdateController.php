<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Updates\Commands\RequestUpdate\RequestUpdateCommand;
use App\Http\Requests\SettingUpdateRequestRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The Update now of the Updates section in the settings.
 */
final readonly class RequestUpdateController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Requests an update from the host updater and goes back to the page.
     */
    public function __invoke(SettingUpdateRequestRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new RequestUpdateCommand());

        return $this->responder->backWithNotice(__('core.controllers.settings.request_update'));
    }
}

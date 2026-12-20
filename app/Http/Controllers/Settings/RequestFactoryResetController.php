<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\CommandBus;
use App\Engine\Updates\Commands\RequestFactoryReset\RequestFactoryResetCommand;
use App\Http\Requests\PasswordConfirmationRequest;
use App\Http\Responses\PageActionResponder;
use App\Http\Support\SetupCode;
use Illuminate\Http\RedirectResponse;

final readonly class RequestFactoryResetController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private SetupCode $setupCode,
    ) {}

    /**
     * Requests that the host updater delete everything in the journal once the password was typed, and goes back to the page
     * with the code that lets this browser make the first account again.
     */
    public function __invoke(PasswordConfirmationRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new RequestFactoryResetCommand());

        return $this->responder
            ->backWithNotice(__('core.pages.settings.danger.factory_reset.notice'))
            ->withCookie($this->setupCode->cookie());
    }
}

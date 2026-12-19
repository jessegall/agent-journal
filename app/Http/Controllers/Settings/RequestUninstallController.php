<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Updates\Commands\RequestUninstall\RequestUninstallCommand;
use App\Http\Requests\UninstallJournalRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class RequestUninstallController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Requests that the host updater remove the journal once its name was typed, and goes back to the page.
     */
    public function __invoke(UninstallJournalRequest $request): RedirectResponse
    {
        $command = new RequestUninstallCommand($request->removesDocker());

        $this->commands->dispatch($command);

        return $this->responder->backWithNotice(__('core.controllers.settings.request_uninstall'));
    }
}

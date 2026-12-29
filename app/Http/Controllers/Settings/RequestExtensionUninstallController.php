<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\UninstallExtension\UninstallExtensionCommand;
use App\Http\Requests\SettingExtensionUninstallRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class RequestExtensionUninstallController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Uninstalls the extension of the address once the password was typed, and goes back to the page.
     */
    public function __invoke(SettingExtensionUninstallRequest $request, string $extension): RedirectResponse
    {
        $command = new UninstallExtensionCommand($extension, $request->deletesData(), $request->backsUp());

        $this->commands->dispatch($command);

        return $this->responder->back();
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\CommandBus;
use App\Engine\Extensions\Commands\InstallExtension\InstallExtensionCommand;
use App\Http\Requests\SettingExtensionInstallRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class RequestExtensionInstallController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Installs the version of the address once the password was typed, and goes back to its page.
     */
    public function __invoke(SettingExtensionInstallRequest $request, string $version): RedirectResponse
    {
        $this->commands->dispatch(new InstallExtensionCommand($version));

        return $this->responder->back();
    }
}

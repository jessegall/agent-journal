<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Extensions\Commands\DeleteKeptData\DeleteKeptDataCommand;
use App\Http\Requests\SettingExtensionDeleteDataRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class RequestExtensionDataDeletionController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Has the kept data of the extension of the address deleted once the password was typed, and goes back to the page.
     */
    public function __invoke(SettingExtensionDeleteDataRequest $request, string $extension): RedirectResponse
    {
        $this->commands->dispatch(new DeleteKeptDataCommand($extension, $request->backsUp()));

        return $this->responder->back();
    }
}

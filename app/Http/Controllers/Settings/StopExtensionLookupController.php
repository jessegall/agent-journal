<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\CommandBus;
use App\Engine\Extensions\Commands\StopExtensionLookup\StopExtensionLookupCommand;
use App\Http\Requests\SettingExtensionLookupLeaveRequest;
use Illuminate\Http\Response;

final readonly class StopExtensionLookupController
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Ends the viewer's look at a link; a beacon sends it, which reads no answer.
     */
    public function __invoke(SettingExtensionLookupLeaveRequest $request): Response
    {
        $this->commands->dispatch(new StopExtensionLookupCommand($request->asked()));

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}

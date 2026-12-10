<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\ChooseNextSessionOptions\ChooseNextSessionOptionsCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\ChooseNextSessionOptionsRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ChooseNextSessionOptionsController
{
    #[DispatchesCommand(ChooseNextSessionOptionsCommand::class)]
    public function __invoke(
        ChooseNextSessionOptionsRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

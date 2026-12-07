<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Agents\Commands\ChooseNextStart\ChooseNextStartCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\ChooseNextStartRequest;
use App\Http\Responses\PageActionResponder;
use Illuminate\Http\RedirectResponse;

final readonly class ChooseNextStartController
{
    #[DispatchesCommand(ChooseNextStartCommand::class)]
    public function __invoke(
        ChooseNextStartRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

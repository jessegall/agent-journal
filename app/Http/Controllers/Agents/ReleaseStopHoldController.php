<?php

declare(strict_types=1);

namespace App\Http\Controllers\Agents;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Agents\ReleaseStopHoldRequest;
use App\Http\Responses\PageActionResponder;
use App\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;
use Illuminate\Http\RedirectResponse;

/**
 * @deprecated
 */
final readonly class ReleaseStopHoldController
{
    #[DispatchesCommand(ReleaseStopHoldCommand::class)]
    public function __invoke(
        ReleaseStopHoldRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

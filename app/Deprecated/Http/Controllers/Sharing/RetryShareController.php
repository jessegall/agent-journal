<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Sharing\ShareActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sharing\Commands\RetryShare\RetryShareCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Asks the gateway to open a pending or failed share again through the bus and returns to its page.
 *
 * @deprecated
 */
final readonly class RetryShareController
{
    #[DispatchesCommand(RetryShareCommand::class)]
    public function __invoke(ShareActionRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RetryShareCommand($request->shareId(), $request->requestKey()));

        return $responses->back();
    }
}

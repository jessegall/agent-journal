<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Sharing\ShareActionRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Sharing\Commands\RevokeShare\RevokeShareCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Revokes a share or dismisses a proposal through the bus and returns to its page.
 *
 * @deprecated
 */
final readonly class RevokeShareController
{
    #[DispatchesCommand(RevokeShareCommand::class)]
    public function __invoke(ShareActionRequest $request, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new RevokeShareCommand($request->shareId(), $request->requestKey()));

        return $responses->back();
    }
}

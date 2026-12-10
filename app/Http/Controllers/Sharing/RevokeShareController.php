<?php

declare(strict_types=1);

namespace App\Http\Controllers\Sharing;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Sharing\ShareActionRequest;
use App\Http\Responses\PageActionResponder;
use App\Sharing\Commands\RevokeShare\RevokeShareCommand;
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

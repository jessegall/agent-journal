<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Sharing;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Http\Requests\Sharing\ApproveProposalRequest;
use App\Deprecated\Http\Sharing\ShareOpener;
use App\Deprecated\Sharing\Commands\ApproveShareRequest\ApproveShareRequestCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Approves an agent's proposal from the owner's saved preview through the bus and opens the share's page.
 *
 * @deprecated
 */
final readonly class ApproveShareRequestController
{
    #[DispatchesCommand(ApproveShareRequestCommand::class)]
    public function __invoke(ApproveProposalRequest $request, ShareOpener $shares): RedirectResponse
    {
        return $shares->approve($request->command());
    }
}

<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Communication;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Communication\MarkAllNotificationsReadRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Marks the first batch and returns while the remaining receipts are marked.
 *
 * @deprecated
 */
final readonly class MarkAllNotificationsReadController
{
    #[DispatchesCommand(MarkNotificationsReadCommand::class)]
    public function __invoke(
        MarkAllNotificationsReadRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

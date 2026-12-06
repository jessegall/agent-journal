<?php

declare(strict_types=1);

namespace App\Http\Controllers\Communication;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Communication\MarkAllNotificationsReadRequest;
use App\Http\Responses\PageActionResponder;
use App\Notifications\Commands\MarkAllNotificationsRead\MarkAllNotificationsReadCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Marks the first batch and returns while the remaining receipts are marked.
 */
final readonly class MarkAllNotificationsReadController
{
    #[DispatchesCommand(MarkAllNotificationsReadCommand::class)]
    public function __invoke(
        MarkAllNotificationsReadRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

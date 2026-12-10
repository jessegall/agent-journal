<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Communication;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Communication\MarkNotificationReadRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Marks one receipt read and goes back to the page, which reloads its notifications with the server's count.
 *
 * @deprecated
 */
final readonly class MarkNotificationReadController
{
    #[DispatchesCommand(MarkNotificationsReadCommand::class)]
    public function __invoke(
        MarkNotificationReadRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

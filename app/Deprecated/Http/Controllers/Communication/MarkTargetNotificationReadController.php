<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Communication;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Requests\Communication\MarkTargetNotificationReadRequest;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Notifications\Commands\MarkNotificationsRead\MarkNotificationsReadCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Marks the actor's receipt of one shown target, such as a report, read and goes back to the page, which reloads
 * its notifications.
 *
 * @deprecated
 */
final readonly class MarkTargetNotificationReadController
{
    #[DispatchesCommand(MarkNotificationsReadCommand::class)]
    public function __invoke(
        MarkTargetNotificationReadRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run($request->command());

        return $responses->back();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Chat\Commands\DockSource\DockSourceCommand;
use Domain\Chat\Data\DockInput;
use Domain\Chat\Data\DockReplyData;
use Domain\Chat\Support\Cards\DockIdentity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\ResponseFactory;

final readonly class DockController
{
    /**
     * The flash key a window's dock offer reads what came of its docking from.
     */
    public const string DOCK_OUTCOME = 'dockOutcome';

    /**
     * Docks the source in the chat the inbox names and answers what came of it: a window's offer gets it as a
     * one-time flash beside the page it shows again, a JSON caller as the answer; a retry under the same key answers
     * the first time.
     */
    #[Dispatches(DockSourceCommand::class)]
    public function __invoke(
        DockInput $input,
        Request $request,
        CommandBus $commands,
        ResponseFactory $inertia,
        PageActionResponses $responses,
    ): DockReplyData|RedirectResponse {
        $source = new DockIdentity($input->type, $input->id);

        $reply = DockReplyData::from(
            $commands->run(new DockSourceCommand($input->inboxId, $source, $input->presentation)),
        );

        if ($request->expectsJson()) {
            return $reply;
        }

        $inertia->flash(self::DOCK_OUTCOME, $reply->outcome->value);

        return $responses->back();
    }
}

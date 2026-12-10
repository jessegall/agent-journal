<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand;
use Domain\Chat\Data\ParticipantInput;
use Illuminate\Http\RedirectResponse;

/**
 * Hands the viewer's place in a group chat to another actor.
 *
 * @deprecated
 */
final readonly class TransferChatController
{
    #[DispatchesCommand(HandOverInboxCommand::class)]
    public function __invoke(
        ParticipantInput $input,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {

        $actor = $actors->actor();
        $to = ActorReference::fromText($input->participant);

        $commands->run(new HandOverInboxCommand(
            $input->inboxId,
            $actor,
            $to,
        ));

        return $responses->back();
    }
}

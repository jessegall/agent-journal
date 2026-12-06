<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\HandOverInbox\HandOverInboxCommand;
use Domain\Chat\Data\ParticipantInput;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;

/**
 * Hands the viewer's place in a group chat to another actor.
 */
final readonly class TransferChatController
{
    #[DispatchesCommand(HandOverInboxCommand::class)]
    public function __invoke(
        ParticipantInput $input,
        ChatCatalogue $chats,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $chats->attached($input->inboxId);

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

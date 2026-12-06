<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\ActorReference;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Chat\Data\ParticipantInput;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;

/**
 * Removes a member from a group chat; the viewer must manage its members.
 */
final readonly class RemoveParticipantController
{
    #[DispatchesCommand(LeaveInboxCommand::class)]
    public function __invoke(
        ParticipantInput $input,
        ChatCatalogue $chats,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $chats->assertEdits($input->inboxId);
        $commands->run(new LeaveInboxCommand($input->inboxId, [ActorReference::fromText($input->participant)]));

        return $responses->back();
    }
}

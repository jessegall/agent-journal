<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\ActorReference;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Chat\Data\ParticipantInput;
use Domain\Chat\Support\ChatDirectory;
use Illuminate\Http\RedirectResponse;

/**
 * Removes a member from a group chat; the viewer must manage its members.
 */
final readonly class RemoveParticipantController
{
    #[Dispatches(LeaveInboxCommand::class)]
    public function __invoke(
        ParticipantInput $input,
        ChatDirectory $chats,
        CommandBus $commands,
        PageActionResponses $responses,
    ): RedirectResponse {
        $chats->assertManages($input->inboxId);
        $commands->run(new LeaveInboxCommand($input->inboxId, [ActorReference::fromText($input->participant)]));

        return $responses->back();
    }
}

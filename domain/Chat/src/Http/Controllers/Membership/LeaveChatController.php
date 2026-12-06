<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use Domain\Chat\Data\ChatInput;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;

/**
 * The viewer leaves a group chat.
 */
final readonly class LeaveChatController
{
    #[DispatchesCommand(LeaveInboxCommand::class)]
    public function __invoke(
        ChatInput $input,
        ChatCatalogue $chats,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $chats->attached($input->inboxId);
        $commands->run(new LeaveInboxCommand($input->inboxId, [$actors->actor()]));

        return $responses->back();
    }
}

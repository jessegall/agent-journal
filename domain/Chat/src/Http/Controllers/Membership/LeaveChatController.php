<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Domain\Chat\Data\ChatInput;
use Illuminate\Http\RedirectResponse;

/**
 * The viewer leaves a group chat.
 *
 * @deprecated
 */
final readonly class LeaveChatController
{
    #[DispatchesCommand(RemoveInboxMembersCommand::class)]
    public function __invoke(
        ChatInput $input,
        CurrentActor $actors,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $caller = $actors->actor();

        $commands->run(new RemoveInboxMembersCommand($input->inboxId, [$caller]));

        return $responses->back();
    }
}

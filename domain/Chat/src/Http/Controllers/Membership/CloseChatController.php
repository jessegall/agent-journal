<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Agents\Models\Agent;
use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use App\Inboxes\Commands\RemoveInboxMembers\RemoveInboxMembersCommand;
use Domain\Chat\Data\ChatInput;
use Illuminate\Http\RedirectResponse;

/**
 * Closes a group chat: every member leaves it; the viewer must manage its members.
 *
 * @deprecated
 */
final readonly class CloseChatController
{
    #[DispatchesCommand(RemoveInboxMembersCommand::class)]
    public function __invoke(
        ChatInput $input,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {

        $members = $this->membersOf($input->inboxId);
        $commands->run(new RemoveInboxMembersCommand($input->inboxId, $members));

        return $responses->back();
    }

    /** @return list<ActorReference> */
    private function membersOf(string $inboxId): array
    {
        $inbox = InboxResolver::one($inboxId)->resolve();

        return [
            ...$inbox->activeActorsOfType(User::class),
            ...$inbox->activeActorsOfType(Agent::class),
        ];
    }
}

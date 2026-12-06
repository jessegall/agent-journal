<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\LeaveInbox\LeaveInboxCommand;
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Support\Resolver\Attributes\Resolver;
use Domain\Chat\Data\ChatInput;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;

/**
 * Closes a group chat: every member leaves it; the viewer must manage its members.
 */
final readonly class CloseChatController
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberResolver $member,

    ) {}

    #[DispatchesCommand(LeaveInboxCommand::class)]
    public function __invoke(
        ChatInput $input,
        ChatCatalogue $chats,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $chats->assertEdits($input->inboxId);

        $members = $this->membersOf($input->inboxId);
        $commands->run(new LeaveInboxCommand($input->inboxId, $members));

        return $responses->back();
    }

    /** @return list<ActorReference> */
    private function membersOf(string $inboxId): array
    {
        return [
            ...$this->member->attachedTo([$inboxId], User::class)->resolve(),
            ...$this->member->attachedTo([$inboxId], Agent::class)->resolve(),
        ];
    }
}

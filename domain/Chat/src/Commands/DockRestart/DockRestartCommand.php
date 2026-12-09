<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\DockRestart;

use App\Actors\ActorReference;
use App\Bus\Attributes\HandledBy;
use App\Bus\Attributes\NeedsOneSnapshot;
use App\Inboxes\Dtos\InboxMemberGroup;
use Domain\Chat\ChatCommand;

/**
 * A restart asked of an agent docks in that agent's own chat with a chat mark that reads its card. The chat's
 * membership and the docked record's visibility and ownership are read without locks.
 *
 * @extends ChatCommand<null>
 */
#[NeedsOneSnapshot]
#[HandledBy(DockRestartHandler::class)]
final readonly class DockRestartCommand extends ChatCommand
{
    public function __construct(
        public string $agentId,
        public string $restartId,
    ) {}

    /**
     * The one who asked and the agent, the members of the chat the restart docks in.
     */
    public function memberGroup(): InboxMemberGroup
    {
        $agent = ActorReference::forAgent($this->agentId);

        return InboxMemberGroup::of([$this->actor(), $agent]);
    }
}

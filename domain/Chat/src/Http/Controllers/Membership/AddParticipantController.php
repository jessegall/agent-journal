<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Inboxes\Commands\JoinInbox\JoinInboxCommand;
use Domain\Chat\Data\ParticipantInput;
use Illuminate\Http\RedirectResponse;

/**
 * Adds a member to a group chat; the viewer must manage its members.
 *
 * @deprecated
 */
final readonly class AddParticipantController
{
    #[DispatchesCommand(JoinInboxCommand::class)]
    public function __invoke(
        ParticipantInput $input,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new JoinInboxCommand($input->inboxId, ActorReference::fromText($input->participant)));

        return $responses->back();
    }
}

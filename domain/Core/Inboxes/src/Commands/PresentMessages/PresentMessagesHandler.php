<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Commands\PresentMessages;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Core\Inboxes\Dto\TurnPresentation;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;

/**
 * Handles the showing of messages to an agent in a turn.
 */
#[Handles(PresentMessagesCommand::class)]
final readonly class PresentMessagesHandler extends CommandHandler
{
    /**
     * Records the messages that still exist as shown to the actor in the turn, and gives them back.
     *
     * @param  PresentMessagesCommand  $command
     * @param  Inbox  $inbox
     * @param  DriverRun  $run
     * @param  Actor  $actor
     * @return list<Message>
     */
    public function handle(PresentMessagesCommand $command, Inbox $inbox, DriverRun $run, Actor $actor): array
    {
        $messages = $inbox->getMessages($command->messageIds);
        $presentation = new TurnPresentation(RunOrigin::of($run), $command->turnId);

        $inbox->present($actor, $run, $messages, $presentation);

        return array_values($messages->all());
    }
}

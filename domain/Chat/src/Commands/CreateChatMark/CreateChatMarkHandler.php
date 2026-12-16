<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\CurrentRun;
use Domain\Chat\Data\CreateChatMarkData;
use Domain\Chat\Dto\MarkWriter;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(CreateChatMarkCommand::class)]
final readonly class CreateChatMarkHandler extends CommandHandler
{
    public function __construct(private CurrentRun $run, private InboxesApi $inboxes) {}

    /**
     * Creates the chat mark for the actor.
     */
    public function handle(
        CreateChatMarkCommand $command,
        Actor $actor,
        CreateChatMarkData $data,
    ): ChatMark {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $isMember = $this->inboxes->isMember($command->inboxId, $actor);
        $writer = MarkWriter::from(['isMember' => $isMember, 'runSubject' => $this->run->subject()]);

        return ChatMark::create($actor, $inbox, $command->toolCallId, $writer, $data);
    }
}

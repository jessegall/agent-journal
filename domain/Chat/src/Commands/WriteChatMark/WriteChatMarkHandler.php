<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\WriteChatMark;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\DriverRunStore;
use Domain\Chat\Dto\MarkWriteConditions;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\InboxesApi;

#[Handles(WriteChatMarkCommand::class)]
final readonly class WriteChatMarkHandler extends CommandHandler
{
    public function __construct(private DriverRunStore $runs, private InboxesApi $inboxes) {}

    /**
     * Writes the mark once, or gives back the one written before for the same occurrence.
     */
    public function handle(WriteChatMarkCommand $command, Actor $actor): ChatMark
    {
        $inbox = $this->inboxes->lockedInboxOf($command->inboxId);
        $conditions = MarkWriteConditions::from([
            'isMember' => $this->inboxes->isMember($command->inboxId, $actor),
            'isRunKnown' => $this->runs->isRunOf($command->write->origin),
            'isRunUnstopped' => $this->runs->isUnstoppedRun($command->write->origin),
        ]);

        $written = ChatMark::query()->withOccurrence($command->write->occurrence)->option();

        return ChatMark::recordOnce($actor, $inbox, $written, $conditions, $command->write);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveRecordMarks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;

/**
 * Removes the marks of records from one chat.
 */
#[Handles(RemoveRecordMarksCommand::class)]
final readonly class RemoveRecordMarksHandler extends CommandHandler
{
    /**
     * Removes each mark and refreshes the conversation.
     */
    public function handle(RemoveRecordMarksCommand $command): void
    {
        $marks = ChatMark::query()->inInbox($command->inboxId)->forRecords($command->records);

        foreach ($marks->get() as $mark) {
            $mark->delete();
        }
    }
}

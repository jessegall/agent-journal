<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\RemoveDeletedRecordMarks;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Chat\Models\ChatMark;

/**
 * Removes the marks of deleted records from every chat.
 */
#[Handles(RemoveDeletedRecordMarksCommand::class)]
final readonly class RemoveDeletedRecordMarksHandler extends CommandHandler
{
    /**
     * Removes each mark.
     */
    public function handle(RemoveDeletedRecordMarksCommand $command): void
    {
        foreach (ChatMark::query()->forRecords($command->records)->inPartsById() as $mark) {
            $mark->delete();
        }
    }
}

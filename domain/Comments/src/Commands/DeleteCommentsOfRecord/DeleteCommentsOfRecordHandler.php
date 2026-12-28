<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteCommentsOfRecord;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(DeleteCommentsOfRecordCommand::class)]
final readonly class DeleteCommentsOfRecordHandler extends CommandHandler
{
    /**
     * Deletes the comments on the record, the replies with them.
     */
    public function handle(DeleteCommentsOfRecordCommand $command): void
    {
        foreach (Comment::query()->onRecord($command->record)->oldestNumberFirst()->get() as $comment) {
            $comment->delete();
        }
    }
}

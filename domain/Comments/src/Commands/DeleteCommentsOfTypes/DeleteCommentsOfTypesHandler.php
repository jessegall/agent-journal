<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\DeleteCommentsOfTypes;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Models\Comment;

#[Handles(DeleteCommentsOfTypesCommand::class)]
final readonly class DeleteCommentsOfTypesHandler extends CommandHandler
{
    /**
     * Deletes them all at once: their records are gone, so there is nobody to notify.
     */
    public function handle(DeleteCommentsOfTypesCommand $command): void
    {
        foreach ($command->types as $type) {
            Comment::query()->onRecordsOfType($type)->delete();
        }
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\CreateComment;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Models\Comment;

#[Handles(CreateCommentCommand::class)]
final readonly class CreateCommentHandler extends CommandHandler
{
    public function handle(Actor $actor, CreateCommentData $data): Comment
    {
        return Comment::create($actor, $data);
    }
}

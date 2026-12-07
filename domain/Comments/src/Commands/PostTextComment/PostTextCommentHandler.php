<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostTextComment;

use App\Bus\Attributes\Atomic;
use App\Bus\Child;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Commands\SubmitComment\SubmitCommentCommand;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentPosition;
use Generator;

/**
 * Posts a comment about a place in a record's text.
 */
#[Atomic]
final readonly class PostTextCommentHandler extends CommentCommandHandler
{
    /**
     * @return Generator<int, SubmitCommentCommand, mixed, RecordIdentity>
     */
    public function handle(PostTextCommentCommand $command): Generator
    {
        $position = CommentPosition::inText($command->range);

        return yield from Child::result(new SubmitCommentCommand(
            $command->target,
            body: $command->body,
            position: $position,
            submissionKey: $command->submissionKey,
        ));
    }
}

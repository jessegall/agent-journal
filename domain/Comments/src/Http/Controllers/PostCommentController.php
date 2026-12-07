<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use App\Support\Data\RecordIdentity;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Commands\PostTextComment\PostTextCommentCommand;
use Domain\Comments\Http\Requests\PostCommentRequest;
use Domain\Comments\Http\Resolvers\CommentTargetResolver;
use Illuminate\Http\RedirectResponse;

/**
 * Posts a comment through the bus and goes back to the page with the comment's id flashed; a refusal comes back as the
 * page's errors.
 */
final readonly class PostCommentController
{
    /**
     * The flash key of the posted comment's id.
     */
    public const string POSTED_COMMENT = 'postedCommentId';

    #[DispatchesCommand(PostCommentCommand::class)]
    #[DispatchesCommand(PostTextCommentCommand::class)]
    public function __invoke(
        PostCommentRequest $request,
        CommandBus $commands,
        CommentTargetResolver $target,
        PageActionResponder $replies,
    ): RedirectResponse {
        $command = $request->command($target->resolve());

        $id = $commands->run($command)->map(static fn (RecordIdentity $comment) => $comment->id);

        return $replies->backWith(self::POSTED_COMMENT, $id);
    }
}

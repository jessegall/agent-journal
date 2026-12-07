<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\SubmitComment;

use App\Records\Contracts\Commentable;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Reads\Contracts\TextContent;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentSubmission;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Domain\Comments\Resolvers\Scopes\SubmissionScope;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Comment::class, SubmissionScope::class)]

/**
 * Submits the comment for its author, anchored to its place when it is about a place in the text. A retry under the
 * same submission key gives the first comment back, and a different comment under that key is refused.
 */
final readonly class SubmitCommentHandler extends CommentCommandHandler
{
    /**
     * @param  CommentResolver<Option<Comment>>  $comment
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private CommentResolver $comment,

        // ----------[ Dependencies ]----------

        private RecordRepository $records,

    ) {}

    public function handle(SubmitCommentCommand $command): string
    {
        $submission = new CommentSubmission($command->target, $command->position, MarkdownText::comment($command->body));
        $submitted = $this->comment->resolve();

        if ($submitted->isDefined()) {
            $comment = $submitted->get();
            $comment->assertSameSubmission($submission);

            return $comment->id;
        }

        $target = $this->commentable($command);
        $comment = Comment::create($target, $command->actor(), $submission, $command->submissionKey);
        $this->anchor($comment, $target, $command);

        return $comment->id;
    }

    /**
     * The record the comment is on, which its author may read and which takes comments.
     */
    private function commentable(SubmitCommentCommand $command): Model&Commentable
    {
        $target = $this->records->requireReadable($command->target);

        if (! $target instanceof Commentable) {
            throw TargetNotCommentable::for($command->target->type);
        }

        return $target;
    }

    /**
     * Anchors a comment about a place in the text to that place in the version it was written on.
     */
    private function anchor(Comment $comment, Model $target, SubmitCommentCommand $command): void
    {
        $range = $command->position->textRange();

        if ($range->isEmpty()) {
            return;
        }

        if (! $target instanceof TextContent) {
            throw TargetHasNoText::for($command->target->type);
        }

        $version = $target->textVersion($range->get()->version);
        $anchor = $comment->createCommentAnchor($range->get()->anchorIn($version));
        $comment->setRelation('anchor', $anchor);
    }
}

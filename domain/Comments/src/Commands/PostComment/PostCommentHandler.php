<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\PostComment;

use App\Deprecated\Models\Support\Contracts\LockingModel;
use App\Deprecated\Records\Contracts\Commentable;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Records\Exceptions\TargetHasNoText;
use App\Deprecated\Records\Reads\Contracts\TextContent;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\Support\CommentSubmission;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resolvers\CommentResolver;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

/**
 * Submits the comment for its author, anchored to its place when it is about a place in the text. A retry under the
 * same submission key gives the first comment back, and a different comment under that key is refused.
 *
 * @deprecated
 */
final readonly class PostCommentHandler extends CommentCommandHandler
{
    /**
     * @param  CommentResolver<Option<Comment>>  $comment
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private CommentResolver $comment,

        // ----------[ Dependencies ]----------

        private RecordRegistry $records,

    ) {}

    public function handle(PostCommentCommand $command): Comment
    {
        $submission = CommentSubmission::submissionOf($command);

        $submitted = $this->comment->submittedAs($command->actor(), $command->submissionKey)->resolve();

        if ($submitted->isDefined()) {
            return $this->repeatedComment($submitted, $submission);
        }

        $target = $this->commentable($command);
        $comment = Comment::create($target, $command->actor(), $submission, $command->submissionKey);

        $this->anchor($comment, $target, $command);

        return $comment;
    }

    /**
     * The comment this submission already made, refused when the same key carried another submission.
     *
     * @param  Option<Comment>  $submitted
     */
    private function repeatedComment(Option $submitted, CommentSubmission $submission): Comment
    {
        $comment = $submitted->get();
        $comment->assertSameSubmission($submission);

        return $comment;
    }

    /**
     * The record the comment is on, which its author may read and which takes comments.
     */
    private function commentable(PostCommentCommand $command): Model&Commentable
    {
        $identity = $command->target;

        $target = $this->records->requireReadable($identity);

        if (! $this->isCommentable($target)) {
            throw TargetNotCommentable::for($identity->type);
        }

        return $target;
    }

    /**
     * Anchors a comment about a place in the text to that place in the version it was written on.
     */
    private function anchor(Comment $comment, Model $target, PostCommentCommand $command): void
    {
        $range = $command->position->textRange();

        if ($range->isEmpty()) {
            return;
        }

        if (! $this->isTextContent($target)) {
            throw TargetHasNoText::for($command->target->type);
        }

        $version = $target->textVersion($range->get()->version);
        $anchor = $comment->createCommentAnchor($range->get()->anchorIn($version));
        $comment->setRelation('anchor', $anchor);
    }

    /** @phpstan-assert-if-true Commentable $target */
    private function isCommentable(
        Model&LockingModel $target,
    ): bool {
        return $target instanceof Commentable;
    }

    /** @phpstan-assert-if-true TextContent $target */
    private function isTextContent(Model $target): bool
    {
        return $target instanceof TextContent;
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments\Commands\WriteComment;

use App\Records\Contracts\Commentable;
use App\Records\Contracts\RecordRepository;
use App\Records\Exceptions\TargetHasNoText;
use App\Records\Reads\Contracts\TextContent;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Domain\Comments\Commands\Support\CommentCommandHandler;
use Domain\Comments\Dtos\CommentSubmission;
use Domain\Comments\Exceptions\TargetNotCommentable;
use Domain\Comments\Models\Comment;
use Domain\Comments\Models\CommentAnchor;
use Domain\Comments\Resolvers\CommentResolver;
use Domain\Comments\Resolvers\Scopes\SubmissionScope;
use Illuminate\Database\Eloquent\Model;
use PhpOption\Option;

// ----------[ Resolver Scopes ]----------

#[Scoped(Comment::class, SubmissionScope::class)]

/**
 * Writes the comment for its author, anchored to its place when it is about a place in the text. A retry under the
 * same submission key gives the first comment back, and a different comment under that key is refused.
 */
final readonly class WriteCommentHandler extends CommentCommandHandler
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

    public function handle(WriteCommentCommand $command): string
    {
        $body = MarkdownText::comment($command->body);
        $digest = new CommentSubmission($command->target, $command->place, $body)->digest();
        $submitted = $this->comment->resolve();

        if ($submitted->isDefined()) {
            return $submitted->get()->idOfSubmission($digest);
        }

        $target = $this->commentable($command);
        $comment = Comment::create($target, $command->dispatchedBy(), $body, $command->submissionKey, $digest);
        $this->anchor($comment, $target, $command);

        return $comment->id;
    }

    /**
     * The record the comment is on, which its author may read and which takes comments.
     */
    private function commentable(WriteCommentCommand $command): Model&Commentable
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
    private function anchor(Comment $comment, Model $target, WriteCommentCommand $command): void
    {
        $range = $command->place->textRange();

        if ($range->isEmpty()) {
            return;
        }

        if (! $target instanceof TextContent) {
            throw TargetHasNoText::for($command->target->type);
        }

        $version = $target->textVersion($range->get()->version);
        $anchor = CommentAnchor::create($comment, $range->get()->anchorIn($version));
        $comment->setRelation('anchor', $anchor);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use App\Http\Data\ReaderLineData;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use PhpOption\None;
use PhpOption\Option;

/**
 * The reads and writes of the Comments domain.
 */
final readonly class CommentsStore
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the comment with the id, if there is one.
     *
     * @return Option<Comment>
     */
    public function find(string $id): Option
    {
        return Comment::findById($id);
    }

    /**
     * Returns the comment with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Comment
    {
        return Comment::query()->findOrFail($id);
    }

    /**
     * Every comment, newest number first, for a list page to page.
     *
     * @return ListQuery<Comment>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Comment::query()->newestNumberFirst());
    }

    /**
     * The comments on a record as reader lines, oldest first.
     *
     * @return list<ReaderLineData>
     */
    public function linesOn(string $record): array
    {
        $comments = Comment::query()->onRecord($record)->oldestNumberFirst()->get();
        $numbers = $comments->pluck('number', 'id')->all();

        return $comments->map(static fn (Comment $comment) => $comment->toReaderLine($numbers))->values()->all();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the comment.
     */
    public function create(Actor $actor, CreateCommentData $data): CommentResource
    {
        return $this->commands->dispatch(new CreateCommentCommand(
            $actor->getKey(),
            $data,
            None::create(),
        ));
    }

    /**
     * Updates the comment.
     */
    public function update(Actor $actor, string $commentId, UpdateCommentData $data): CommentResource
    {
        return $this->commands->dispatch(new UpdateCommentCommand(
            $actor->getKey(),
            $commentId,
            $data,
        ));
    }

    /**
     * Deletes the comment.
     */
    public function delete(Actor $actor, string $commentId): void
    {
        $this->commands->dispatch(new DeleteCommentCommand($actor->getKey(), $commentId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The way into the Comments domain: its reads and writes, for pages, tools, listeners, states and other domains.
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
     * Gives the comment with the id, refusing when there is none.
     */
    public function findOrFail(string $id): Comment
    {
        return Comment::query()->withId($id)->firstOrFail();
    }

    /**
     * Every comment, newest number first, for a list page to page.
     *
     * @return Builder<Comment>
     */
    public function listQuery(): Builder
    {
        return Comment::query()->newestNumberFirst();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the comment.
     */
    public function create(Actor $actor, CreateCommentData $data): CommentResource
    {
        return $this->commands->dispatch(new CreateCommentCommand($actor->getKey(), $data));
    }

    /**
     * Updates the comment.
     */
    public function update(Actor $actor, string $commentId, UpdateCommentData $data): CommentResource
    {
        return $this->commands->dispatch(new UpdateCommentCommand($actor->getKey(), $commentId, $data));
    }

    /**
     * Deletes the comment.
     */
    public function delete(Actor $actor, string $commentId): void
    {
        $this->commands->dispatch(new DeleteCommentCommand($actor->getKey(), $commentId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use App\Engine\Options\Option;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Spatie\LaravelData\Optional;

/**
 * The reads and writes of the Comments domain.
 */
final readonly class CommentsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * Finds the comment with the id, if there is one.
     *
     * @param  string  $id
     * @return Option<CommentResource>
     */
    public function find(string $id): Option
    {
        return Comment::findById($id)->map(static fn (Comment $comment): CommentResource => $comment->asResource());
    }

    /**
     * Returns the comment with the id, and fails when there is none.
     */
    public function findOrFail(string $id): CommentResource
    {
        return Comment::query()->findOrFail($id)->asResource();
    }

    // ----------[ Writes ]----------

    /**
     * Creates the comment.
     */
    public function create(string $text, string $record): CommentResource
    {
        $data = CreateCommentData::from([
            'text' => $text,
            'record' => $record,
        ]);

        return $this->commands->dispatch(new CreateCommentCommand($data));
    }

    /**
     * Updates the comment.
     */
    public function update(
        string $commentId,
        string|Optional $text = new Optional(),
        string|Optional $record = new Optional(),
    ): CommentResource {
        $data = UpdateCommentData::from([
            'text' => $text,
            'record' => $record,
        ]);

        return $this->commands->dispatch(new UpdateCommentCommand($commentId, $data));
    }

    /**
     * Deletes the comment.
     */
    public function delete(string $commentId): void
    {
        $this->commands->dispatch(new DeleteCommentCommand($commentId));
    }
}

<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\CreateComment\CreateCommentHandler;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentHandler;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentHandler;
use Domain\Comments\Data\CreateCommentData;
use Domain\Comments\Data\UpdateCommentData;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Models\Comment;
use Domain\Comments\Resources\CommentResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Comments domain: a remark written on a record of any domain, such as a task or a document. The one way in for every other part.
 */
final readonly class CommentsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateCommentHandler::class,
            UpdateCommentHandler::class,
            DeleteCommentHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateCommentTool::class,
            UpdateCommentTool::class,
            DeleteCommentTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['comment' => Comment::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new CommentSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('comments.index', 'Comments', Icon::Records),
        );
    }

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

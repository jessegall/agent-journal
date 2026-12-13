<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\Contracts\ReaderAdditionProvider;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Http\CommentsReaderAddition;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Models\Comment;
use Override;

/**
 * The Comments domain: a remark written on a record of any domain, such as a task or a document.
 */
final readonly class CommentsDomain implements Domain, ReaderAdditionProvider
{
    // ----------[ Registration ]----------

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function api(): string
    {
        return CommentsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateCommentCommand::class,
            UpdateCommentCommand::class,
            DeleteCommentCommand::class,
        ];
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            CreateCommentTool::class,
            UpdateCommentTool::class,
            DeleteCommentTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'comment' => Comment::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new CommentSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of(new NavigationItem('comments.index', 'Comments', Icon::Records));
    }

    #[Override]
    public function readerAdditions(): array
    {
        return [
            CommentsReaderAddition::class,
        ];
    }

    #[Override]
    public function pages(): array
    {
        return [];
    }
}

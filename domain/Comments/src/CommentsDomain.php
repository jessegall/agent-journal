<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use App\Http\Pages\Contracts\ReaderAdditionProvider;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Http\CommentsReaderAddition;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Models\Comment;

/**
 * The Comments domain: a remark written on a record of any domain, such as a task or a document.
 */
final readonly class CommentsDomain implements Domain, ReaderAdditionProvider
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function commands(): array
    {
        return [
            CreateCommentCommand::class,
            UpdateCommentCommand::class,
            DeleteCommentCommand::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'comment' => Comment::class,
        ];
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
            new NavigationItem(
                'comments.index',
                'Comments',
                Icon::Records,
            ),
        );
    }

    public function readerAdditions(): array
    {
        return [
            CommentsReaderAddition::class,
        ];
    }

    public function childPages(): array
    {
        return [];
    }
}

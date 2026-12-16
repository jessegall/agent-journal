<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Contracts\ReaderExtensionProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Comments\Http\Menus\CommentMenuExtension;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Models\Comment;
use Override;

/**
 * The Comments domain: a remark written on a record of any domain, such as a task or a document.
 */
final readonly class CommentsDomain implements ActionMarkProvider, Domain, MenuExtensionProvider, ReaderExtensionProvider, ScreenProvider
{
    #[Override]
    public function title(): string
    {
        return __('comments.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('comments.domain.description');
    }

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
    public function actionMarks(): array
    {
        $preview = new MarkPreview(__('comments.mark.request'), Icon::Reply);

        return [
            new ActionDefinition('comments', MarkStep::Request, $preview, isDefault: true),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexCommentsTool::class,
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
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            CommentsIndexPage::class,
            CommentShowPage::class,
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

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function readerExtensions(): array
    {
        return [
            CommentsReaderExtension::class,
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            CommentMenuExtension::class,
        ];
    }
}

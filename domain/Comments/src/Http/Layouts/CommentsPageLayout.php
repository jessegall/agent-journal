<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts;

use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Comments\CommentsStore;
use Domain\Comments\Models\Comment;
use Illuminate\Database\Eloquent\Builder;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every comment, newest number first: the list every comment page shows.
 *
 * @extends ListPageLayout<Comment>
 */
abstract class CommentsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CommentsStore::class)]
    public CommentsStore $comments;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'comments/Index';
    }

    /**
     * The title of the comments list.
     */
    final protected function title(): string
    {
        return 'Comments';
    }

    final protected function query(): Builder
    {
        return $this->comments->listQuery();
    }

    /**
     * The notice shown when there are no comments.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Speech, 'No comments yet', 'A comment is written on a record, such as a task or a document.');
    }

    final protected function listHref(): string
    {
        return route('comments.index');
    }
}

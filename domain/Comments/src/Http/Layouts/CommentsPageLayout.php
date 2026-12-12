<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Comments\Models\Comment;

/**
 * Every comment, newest number first: the list every comment page shows.
 *
 * @extends ListPageLayout<Comment>
 */
abstract class CommentsPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Comment::query()->newestNumberFirst());
    }

    /**
     * The notice shown when there are no comments.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => 'No comments yet',
            'text' => 'A comment is written on a record, such as a task or a document.',
        ]);
    }

    final protected function listHref(): string
    {
        return route('comments.index');
    }
}

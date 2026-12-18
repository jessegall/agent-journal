<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Comments\Models\Comment;
use Override;

/**
 * Every comment, newest number first: the list every comment page shows.
 *
 * @extends ListPageLayout<Comment>
 */
abstract class CommentsPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('comments.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Comment::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('comments.empty_notice.title'),
            'text' => __('comments.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('comments.index');
    }
}

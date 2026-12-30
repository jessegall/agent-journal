<?php

declare(strict_types=1);

namespace Domain\Comments\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Comments\Models\Comment;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every comment the viewer may see, newest number first: the list every comment page shows.
 *
 * @extends ListPageLayout<Comment>
 */
abstract class CommentsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    #[Override]
    final public function title(): string
    {
        return __('comments.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(Comment::query()->visibleTo($this->current->actor())->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Speech, __('comments.empty_notice.title'), __('comments.empty_notice.text'));
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('comments.index');
    }

    #[Override]
    final protected function landingReloadSignals(): array
    {
        return [];
    }
}

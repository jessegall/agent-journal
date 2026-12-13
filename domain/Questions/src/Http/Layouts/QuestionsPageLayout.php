<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Questions\Models\Question;
use Override;

/**
 * Every question, newest number first: the list every question page shows.
 *
 * @extends ListPageLayout<Question>
 */
abstract class QuestionsPageLayout extends ListPageLayout
{
    #[Override]
    final protected function title(): string
    {
        return __('questions.title');
    }

    #[Override]
    final protected function query(): ListQuery
    {
        return new ListQuery(Question::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => __('questions.empty_notice.title'),
            'text' => __('questions.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('questions.index');
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Questions\Models\Question;

/**
 * Every question, newest number first: the list every question page shows.
 *
 * @extends ListPageLayout<Question>
 */
abstract class QuestionsPageLayout extends ListPageLayout
{
    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'questions/Index';
    }

    /**
     * The heading of the questions page.
     */
    final protected function title(): string
    {
        return 'Questions';
    }

    final protected function query(): ListQuery
    {
        return new ListQuery(Question::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no questions.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Speech,
            'title' => 'No questions yet',
            'text' => 'A question waits here until it is answered.',
        ]);
    }

    final protected function listHref(): string
    {
        return route('questions.index');
    }
}

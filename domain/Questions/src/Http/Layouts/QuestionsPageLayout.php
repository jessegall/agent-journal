<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Questions\Models\Question;
use Domain\Questions\QuestionsDomain;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every question, newest number first: the list every question page shows.
 *
 * @extends ListPageLayout<Question>
 */
abstract class QuestionsPageLayout extends ListPageLayout
{
    public function __construct(protected readonly QuestionsDomain $questions) {}

    final protected function component(): string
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

    final protected function query(): Builder
    {
        return $this->questions->listQuery();
    }

    /**
     * Makes the list item for a question.
     *
     * @param  Question  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('questions.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Speech);
    }

    /**
     * The notice shown while there are no questions.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Speech, 'No questions yet', 'A question waits here until it is answered.');
    }

    final protected function listHref(): string
    {
        return route('questions.index');
    }
}

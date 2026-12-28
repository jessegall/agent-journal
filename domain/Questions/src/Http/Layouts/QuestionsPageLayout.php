<?php

declare(strict_types=1);

namespace Domain\Questions\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Engine\Domains\ModelQuery;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\ReaderLineData;
use App\Http\Data\ReaderSectionData;
use App\Http\Layouts\ListPageLayout;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Override;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every question, newest number first: the list every question page shows.
 *
 * @extends ListPageLayout<Question>
 */
abstract class QuestionsPageLayout extends ListPageLayout
{
    /**
     * The most questions the landing page lists.
     */
    private const int LANDING_MAXIMUM = 5;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $current;

    /**
     * {@inheritDoc}
     */
    #[Override]
    final public function title(): string
    {
        return __('questions.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery($this->questions()->newestNumberFirst());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function statusType(): Option
    {
        return new Some(QuestionStatus::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(Icon::Speech, __('questions.empty_notice.title'), __('questions.empty_notice.text'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function listHref(): string
    {
        return route('questions.index');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingLine(): Option
    {
        $count = $this->openCount();

        return new Some(trans_choice('questions.landing.line', $count, ['count' => $count]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function landingSections(): array
    {
        $total = $this->openCount();
        $open = $this->questions()->newestOpenFirst(self::LANDING_MAXIMUM)->get();
        $lines = $open->map(self::openLineOf(...))->values()->all();

        return [ReaderSectionData::withTotal(__('questions.landing.waiting'), $lines, $total)];
    }

    /**
     * The total number of open questions the viewer may see on this landing page.
     */
    private function openCount(): int
    {
        return once(fn (): int => $this->questions()->open()->count());
    }

    /**
     * The questions the viewer may see.
     *
     * @return ModelQuery<Question>
     */
    private function questions(): ModelQuery
    {
        return Question::query()->visibleTo($this->current->actor());
    }

    /**
     * A question that waits for its answer, with its number under it, and Open.
     */
    private static function openLineOf(Question $question): ReaderLineData
    {
        $href = route('questions.show', $question->id);
        $number = __('questions.from_question.with_meta', ['number' => $question->number]);
        $open = PageActionData::visit(__('questions.landing.open'), $href);

        return ReaderLineData::withLineAndAction($question->title, $number, $open);
    }
}

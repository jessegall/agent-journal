<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(QuestionsIndexPage::class)]
final class QuestionsIndexPageTest extends EngineTestCase
{
    use CountsDatabaseQueries;

    public function test_the_questions_show_newest_number_first(): void
    {
        $this->actor();

        $this->question();

        $newest = $this->question();

        $this->get('/questions')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Questions')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id)
            ->where('results.items.0.label', __('questions.list_item.from_question.label', [
                'number' => $newest->number,
                'title' => 'Which database?',
            ])));
    }

    public function test_the_landing_lists_the_questions_that_wait_for_an_answer(): void
    {
        $this->actor();

        $question = $this->question();

        $this->get('/questions')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.line', trans_choice('questions.landing.line', 1, ['count' => 1]))
            ->where('landing.sections.0.title', __('questions.landing.waiting'))
            ->where('landing.sections.0.lines.0.text', 'Which database?')
            ->where('landing.sections.0.lines.0.action.href', route('questions.show', $question->id)));
    }

    public function test_the_landing_lists_a_few_questions_and_counts_all_of_them(): void
    {
        $this->actor();

        foreach (range(1, 7) as $unused) {
            $this->question();
        }

        $show = fn () => $this->get('/questions')->assertInertia(fn (AssertableInertia $page) => $page
            ->has('landing.sections.0.lines', 5)
            ->where('landing.sections.0.count', 7)
            ->where('landing.line', trans_choice('questions.landing.line', 7, ['count' => 7]))
            ->has('results.items', 7));
        $queries = $this->queriesOn('questions', $show);
        $counts = array_filter($queries, static fn (string $sql): bool => str_starts_with($sql, 'select count(')
            && str_contains($sql, 'and "status" = ?'));

        $this->assertCount(1, $counts, implode("\n", $queries));
    }

    private function question(): QuestionResource
    {
        return $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );
    }

    public function test_the_open_questions_stand_above_the_answered_ones(): void
    {
        $this->actor();

        $open = $this->question();
        $answered = $this->question();

        $this->dispatch(new AnswerQuestionCommand($answered->id, AnswerQuestionData::new('Postgres.')));

        $this->get('/questions')->assertInertia(fn (AssertableInertia $page) => $page
            ->where('results.items.0.key', $open->id)
            ->where('results.items.1.key', $answered->id)
            ->where('results.sections', fn (Collection $sections): bool => $sections->pluck('total', 'key')->all() === [
                QuestionStatus::Open->value => 1,
                QuestionStatus::Answered->value => 1,
            ]));
    }
}

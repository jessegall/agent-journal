<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Http\Actions\ReaderActionAddress;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\Models\Question;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Illuminate\Testing\Fluent\AssertableJson;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\OpensRecordMenus;

#[TestSubject(QuestionShowPage::class)]
final class QuestionShowPageTest extends EngineTestCase
{
    use OpensRecordMenus;
    use SeedsQuestions;

    public function test_the_question_shows_beside_the_list(): void
    {
        $question = $this->question();

        $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $question->id)
            ->where('detail.component.path', 'components/reader/QuestionReader')
            ->where('title', 'Which database?')
            ->where('reader.title', 'Which database?')
            ->where('reader.meta', __('questions.from_question.with_meta', ['number' => $question->number]))
            ->where('reader.fields.0.label', __('questions.reader.asked'))
            ->where('reader.contextMenu.mark', $this->opensMenu(
                static fn (AssertableJson $menu): AssertableJson => $menu
                    ->where('groups.0.items.0.label', __('questions.actions.answer'))
            ))
            ->where('question.context', 'Postgres or SQLite.')
            ->where('question.answerUrl', ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id)));
    }

    public function test_a_question_answered_on_its_page_is_answered_everywhere(): void
    {
        $question = $this->question();
        $address = ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id);

        $this->post($address, ['answer' => 'Postgres.']);

        $answeredBy = __('questions.reader.answered_by', ['name' => $this->current()->actor()->name()]);

        $this->assertSame('Postgres.', Question::query()->findOrFail($question->id)->asResource()->answer->get());

        $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('question.answer', 'Postgres.')
            ->where('question.answeredBy', $answeredBy)
            ->missing('reader.state'));
    }

    public function test_deleting_the_question_asks_with_its_title(): void
    {
        $question = $this->question();

        $menu = $this->menuOn($this->get("/questions/{$question->id}"));
        $delete = array_last($menu['groups'])['items'][0]['action']['page'];

        $this->assertSame(__('questions.actions.delete_question', ['name' => 'Which database?']), $delete['confirm']);
    }

    public function test_an_unknown_question_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/questions/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use App\Http\Actions\ReaderActionAddress;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\QuestionsApi;
use Domain\Questions\Resources\QuestionResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(QuestionShowPage::class)]
final class QuestionShowPageTest extends EngineTestCase
{
    public function test_the_question_shows_beside_the_list(): void
    {
        $question = $this->question();

        $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('selectedKey', $question->id)
            ->where('frame.slotComponent.path', 'components/reader/QuestionReader')
            ->where('reader.title', 'Which database?')
            ->where('reader.meta', __('questions.from_question.with_meta', ['number' => $question->number]))
            ->where('reader.fields.0.label', __('questions.reader.asked'))
            ->where('reader.menu.groups.0.items.0.label', __('questions.actions.answer'))
            ->where('card.context', 'Postgres or SQLite.')
            ->where('card.answerUrl', ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id)));
    }

    public function test_a_question_answered_on_its_page_is_answered_everywhere(): void
    {
        $question = $this->question();
        $address = ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id);

        $this->post($address, ['answer' => 'Postgres.']);

        $this->assertSame('Postgres.', $this->domain(QuestionsApi::class)->findOrFail($question->id)->answer->get());

        $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('card.answer', 'Postgres.')
            ->where('reader.state.label', QuestionStatus::Answered->label()));
    }

    public function test_an_unknown_question_is_not_found(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get('/questions/01JABCDEFGHJKMNPQRSTVWXYZ0')->assertNotFound();
    }

    private function question(): QuestionResource
    {
        $this->actor();

        return $this->domain(QuestionsApi::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));
    }
}

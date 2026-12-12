<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\QuestionsStore;
use Domain\Questions\Resources\QuestionResource;
use Inertia\Testing\AssertableInertia;

#[Tests(QuestionShowPage::class)]
final class QuestionShowPageTest extends EngineTestCase
{
    public function test_the_question_shows_beside_the_list(): void
    {
        $question = $this->question();

        $this->get("/questions/{$question->id}")->assertInertia(fn (AssertableInertia $page) => $page
            ->component('questions/Index')
            ->where('selectedKey', $question->id)
            ->where('frame.slotComponent.path', 'components/reader/RecordReader')
            ->where('reader.subtitle', 'Which database?')
            ->where('reader.body', 'Postgres or SQLite.'));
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

        return $this->domain(QuestionsStore::class)->create(CreateQuestionData::from([
            'title' => 'Which database?',
            'context' => 'Postgres or SQLite.',
        ]));
    }
}

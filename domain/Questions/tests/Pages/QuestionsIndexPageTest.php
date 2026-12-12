<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Pages;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Domain\Questions\QuestionsStore;
use Domain\Questions\Resources\QuestionResource;
use Inertia\Testing\AssertableInertia;

#[Tests(QuestionsIndexPage::class)]
final class QuestionsIndexPageTest extends EngineTestCase
{
    public function test_the_questions_show_newest_number_first(): void
    {
        $this->question();
        $newest = $this->question();

        $this->get('/questions')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('questions/Index')
            ->where('frame.title', 'Questions')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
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

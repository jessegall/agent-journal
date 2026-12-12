<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\QuestionsStore;
use Domain\Questions\Resources\QuestionResource;

#[Tests(UpdateQuestionCommand::class)]
final class UpdateQuestionTest extends EngineTestCase
{
    public function test_the_segments_given_change(): void
    {
        $question = $this->question();
        $this->recordEvents();

        $updated = $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['answer' => 'Postgres.'])));

        $this->assertSame('Postgres.', $updated->answer->get());
        $this->assertRaised(QuestionUpdated::class);
    }

    public function test_an_ended_question_stays_ended(): void
    {
        $question = $this->question();
        $actor = $this->actor()->getKey();
        $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Answered])));
        $moved = new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Open]));

        $this->assertThrows(fn () => $this->dispatch($moved), QuestionRefused::class);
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

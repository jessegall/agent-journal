<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\QuestionsApi;
use Domain\Questions\Resources\QuestionResource;

#[CommandTest(UpdateQuestionCommand::class)]
final class UpdateQuestionTest extends EngineTestCase
{
    public function test_the_segments_given_change(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $updated = $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['context' => 'SQLite.'])));

        $this->assertSame('SQLite.', $updated->context);
        $this->assertRaised(QuestionUpdated::class);
    }

    public function test_an_ended_question_stays_ended(): void
    {
        $question = $this->question();
        $actor = $this->actor()->getKey();

        $this->dispatch(new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Revoked])));

        $moved = new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Open]));

        $this->assertThrows(fn () => $this->dispatch($moved), QuestionRefused::class);
    }

    public function test_a_question_is_called_answered_only_with_its_answer(): void
    {
        $question = $this->question();
        $answered = new UpdateQuestionCommand($question->id, UpdateQuestionData::from(['status' => QuestionStatus::Answered]));

        $this->assertThrows(
            fn () => $this->dispatch($answered),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.without_answer',
        );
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

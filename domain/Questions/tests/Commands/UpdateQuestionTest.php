<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Events\QuestionUpdated;
use Domain\Questions\Exceptions\QuestionRefused;
use Domain\Questions\Resources\QuestionResource;

#[CommandTest(UpdateQuestionCommand::class)]
final class UpdateQuestionTest extends EngineTestCase
{
    public function test_the_segments_given_change(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateQuestionCommand($question->id, UpdateQuestionData::new(context: 'SQLite.')),
        );

        $this->assertSame('SQLite.', $updated->context);
        $this->assertRaised(QuestionUpdated::class);
    }

    public function test_an_ended_question_stays_ended(): void
    {
        $question = $this->question();
        $actor = $this->actor()->actorId();

        $this->dispatch(
            new UpdateQuestionCommand($question->id, UpdateQuestionData::fromQuestionStatus(QuestionStatus::Revoked)),
        );

        $moved = new UpdateQuestionCommand($question->id, UpdateQuestionData::fromQuestionStatus(QuestionStatus::Open));

        $this->assertThrows(fn () => $this->dispatch($moved), QuestionRefused::class);
    }

    public function test_a_question_is_called_answered_only_with_its_answer(): void
    {
        $question = $this->question();

        $answered = new UpdateQuestionCommand(
            $question->id,
            UpdateQuestionData::fromQuestionStatus(QuestionStatus::Answered),
        );

        $this->assertThrows(
            fn () => $this->dispatch($answered),
            fn (QuestionRefused $refused) => $refused->refusal === 'question.without_answer',
        );
    }

    private function question(): QuestionResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateQuestionCommand(
                CreateQuestionData::new(title: 'Which database?', context: 'Postgres or SQLite.'),
            ),
        );
    }
}

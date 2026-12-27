<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Commands;

use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Events\QuestionDeleted;
use Domain\Questions\Tests\Support\SeedsQuestions;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(DeleteQuestionCommand::class)]
final class DeleteQuestionTest extends EngineTestCase
{
    use SeedsQuestions;

    public function test_the_question_goes(): void
    {
        $question = $this->question();

        $this->recordEvents();

        $this->dispatch(new DeleteQuestionCommand($question->id));

        $this->assertDatabaseCount('questions', 0);
        $this->assertRaised(QuestionDeleted::class);
    }
}

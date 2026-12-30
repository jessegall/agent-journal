<?php

declare(strict_types=1);

namespace Domain\Questions\Tests\Support;

use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use PHPUnit\Framework\Assert;
use Tests\Support\Journal\AssertableJournal;

/**
 * What a journal can be asserted on for questions.
 */
final class QuestionAssertableJournal extends AssertableJournal
{
    /**
     * Asserts the question is answered with these words.
     */
    public function assertQuestionWasAnswered(string $questionId, string $answer): self
    {
        $question = Question::query()->whereKey($questionId)->sole();

        Assert::assertSame([QuestionStatus::Answered, $answer], [$question->status, $question->answer->get()]);

        return $this;
    }
}

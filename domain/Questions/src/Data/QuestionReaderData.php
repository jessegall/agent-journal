<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Http\Data\RecordReaderData;
use Domain\Questions\Models\Question;

/**
 * A question as the reader beside its list shows it, built from the model.
 */
final class QuestionReaderData extends RecordReaderData
{
    private const string READER_STATUS = 'Status';

    private const string READER_ANSWER = 'Answer';

    /**
     * The question with its status, its answer once it has one, and its context.
     */
    public static function fromQuestion(Question $question): RecordReaderData
    {
        return self::titled("Question {$question->number}")
            ->withSubtitle($question->title)
            ->withField(self::READER_STATUS, $question->status->value)
            ->withFieldWhenSet(self::READER_ANSWER, $question->answer)
            ->withBody($question->context);
    }
}

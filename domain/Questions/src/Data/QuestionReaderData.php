<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Questions\Models\Question;

/**
 * A question as the reader beside its list shows it, built from the model.
 */
final class QuestionReaderData extends RecordReaderData
{
    /**
     * The question with its status; its page adds why it is asked and its answer.
     */
    public static function fromQuestion(Question $question): RecordReaderData
    {
        return self::titled(__('questions.from_question.title', ['number' => $question->number]))
            ->withIcon(Icon::Speech)
            ->withSubtitle($question->title)
            ->withState($question->status->label(), $question->status->tone());
    }
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Questions\Models\Question;
use PhpOption\Option;

/**
 * A question as the reader beside its list shows it, built from the model.
 */
final class QuestionReaderData extends RecordReaderData
{
    /**
     * The question with its status; its page adds why it was raised and its answer.
     */
    public static function fromQuestion(Question $question): RecordReaderData
    {
        $added = Option::fromValue($question->created_at?->isoFormat(__('questions.reader.time_format')));

        return self::titled($question->title)
            ->withIcon(Icon::Speech)
            ->withMeta(__('questions.from_question.with_meta', ['number' => $question->number]))
            ->withState($question->status->label(), $question->status->tone())
            ->withFieldWhenSet(__('questions.reader.asked'), $added);
    }
}

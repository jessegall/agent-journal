<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Questions\Models\Question;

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
        $meta = __('questions.from_question.with_meta', ['number' => $question->number]);

        $reader = self::ofStatus($question->title, Icon::Speech, $question->status->iconStatus(), $meta);

        foreach (Option::fromValue($question->created_at) as $createdAt) {
            $reader = $reader->withTimeField(__('questions.reader.asked'), $createdAt->toImmutable());
        }

        return $reader;
    }
}

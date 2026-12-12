<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Questions\Models\Question;

/**
 * A question as an item of its list, built from the model.
 */
final class QuestionListItemData extends ListPageItemData
{
    /**
     * The question as an item of the questions list.
     */
    public static function fromQuestion(Question $question): ListPageItemData
    {
        $href = route('questions.show', $question->id);
        $label = "#{$question->number} {$question->title}";

        return self::of($question->id, $label, Icon::Speech, $href)->withLine($question->status->value);
    }
}

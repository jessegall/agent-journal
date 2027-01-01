<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Questions\Enums\ShownType;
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

        $values = [
            'number' => $question->number,
            'title' => $question->title,
        ];

        $label = __('questions.list_item.from_question.label', $values);

        $item = self::of($question->id, $label, Icon::Speech, $href)->withLine($question->status->label());

        return $item->withIconStatus($question->status->iconStatus(), $question->status->label())
            ->withImage(self::pictureOf($question));
    }

    /**
     * The first picture the question shows, small in front of its item; none when it shows no picture first.
     *
     * @param  Question  $question
     * @return Option<string>
     */
    private static function pictureOf(Question $question): Option
    {
        return $question->shownAt($question->version, 0)
            ->filter(static fn (ShownThingData $thing): bool => $thing->type->is(ShownType::Picture))
            ->map(static fn (): string => route('questions.shown', [$question->id, $question->version, 0]));
    }
}

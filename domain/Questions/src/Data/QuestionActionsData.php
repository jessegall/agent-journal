<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Models\Question;

/**
 * A question's actions, in its list item's menu, built from the model.
 */
final class QuestionActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this question?';

    private const string DELETED = 'Question deleted.';

    /**
     * Deleting the question, once it is confirmed.
     */
    public static function fromQuestion(Question $question): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeleteQuestionCommand::class,
            $question->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}

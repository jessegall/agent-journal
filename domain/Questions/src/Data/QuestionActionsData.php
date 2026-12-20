<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\RecordActionsData;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;

/**
 * A question's actions in its list item's menu and on its reader, built from the model.
 */
final class QuestionActionsData extends RecordActionsData
{
    /**
     * Answering an open question, then deleting it once it is confirmed.
     */
    public static function fromQuestion(Question $question): self
    {
        return self::answerOf($question, self::of([]))
            ->withDelete(
                DeleteQuestionCommand::class,
                $question->id,
                __('questions.actions.delete_question'),
                __('questions.actions.deleted'),
            );
    }

    /**
     * The actions with Answer as the main one while the question is open.
     */
    private static function answerOf(Question $question, self $actions): self
    {
        if ($question->status->isNot(QuestionStatus::Open)) {
            return $actions;
        }

        $address = ReaderActionAddress::of(AnswerQuestionCommand::class, $question->id, [
            'notice' => __('questions.actions.answered'),
        ]);

        $field = CreationFieldData::multiline(
            'answer',
            __('questions.actions.answer_label'),
            __('questions.actions.answer_placeholder'),
        );

        $form = CreationFormData::of(
            DialogReferenceData::to(AnswerQuestionCommand::class),
            __('questions.actions.answer'),
            [$field],
            __('questions.actions.answer'),
            $address,
        );

        return $actions->withPrimaryForm(__('questions.actions.answer'), $form);
    }
}

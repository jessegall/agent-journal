<?php

declare(strict_types=1);

namespace Domain\Questions\Exceptions;

use App\Engine\Bus\Exceptions\DomainRefusal;
use Domain\Questions\Enums\QuestionStatus;

/**
 * Thrown when a change to a question is refused.
 */
final class QuestionRefused extends DomainRefusal
{
    /**
     * The field a late answer is refused under, which no form shows, as the question then shows how it ended.
     */
    public const string CLOSED_FIELD = 'closed';

    /**
     * The refusal for answering a question that has ended.
     */
    public static function closed(int $number): self
    {
        $status = QuestionStatus::Answered->value;

        $message = __('questions.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]);

        return new self('question.ended', $message, self::CLOSED_FIELD);
    }

    /**
     * The refusal for moving a question that has ended.
     */
    public static function ended(int $number, string $status): self
    {
        return new self('question.ended', __('questions.refused.ended', [
            'number' => $number,
            'status' => $status,
        ]));
    }

    /**
     * The refusal for an answer of the agent above the one that asked while a user keeps such answers to themselves.
     */
    public static function forTheUser(int $number): self
    {
        return new self('question.for_the_user', __('questions.refused.for_the_user', ['number' => $number]));
    }

    /**
     * The refusal for an agent that answers or changes a question only a user may answer.
     */
    public static function userOnly(int $number): self
    {
        return new self('question.user_only', __('questions.refused.user_only', ['number' => $number]));
    }

    /**
     * The refusal for a withdrawal by somebody who did not ask the question and is no user who may change it.
     */
    public static function notYours(int $number): self
    {
        return new self('question.not_yours', __('questions.refused.not_yours', ['number' => $number]));
    }

    /**
     * The refusal for calling a question answered without giving its answer.
     */
    public static function withoutAnswer(int $number): self
    {
        return new self('question.without_answer', __('questions.refused.without_answer', ['number' => $number]));
    }
}

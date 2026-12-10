<?php

declare(strict_types=1);

namespace Domain\Questions\Dtos;

use Domain\Questions\Models\Question;
use Spatie\LaravelData\Dto;

/**
 * How a question's notification is named: the target key its links are read under, and the key of the one occurrence
 * a question issues, so a replay finds it.
 *
 * @deprecated
 */
final class QuestionNotificationKey extends Dto
{
    /**
     * The target key a question's notification links are read under: the question's link type.
     */
    public static function target(): string
    {
        return Question::linkType();
    }

    public static function occurrenceKey(string $questionId): string
    {
        return "question:{$questionId}";
    }
}

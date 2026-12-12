<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

/**
 * A question got its answer.
 */
final readonly class QuestionAnswered implements QuestionEvent
{
    public function __construct(
        public string $questionId,
        public int $number,
        public string $answer,
    ) {}
}

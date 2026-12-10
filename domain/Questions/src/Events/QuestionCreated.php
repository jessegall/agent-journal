<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

/**
 * A question was created.
 */
final readonly class QuestionCreated implements QuestionEvent
{
    public function __construct(public string $questionId, public int $number) {}
}

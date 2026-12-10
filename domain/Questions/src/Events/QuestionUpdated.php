<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

/**
 * A question changed.
 */
final readonly class QuestionUpdated implements QuestionEvent
{
    public function __construct(public string $questionId, public int $number) {}
}

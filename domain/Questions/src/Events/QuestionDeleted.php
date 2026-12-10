<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

/**
 * A question was deleted.
 */
final readonly class QuestionDeleted implements QuestionEvent
{
    public function __construct(public string $questionId, public int $number) {}
}

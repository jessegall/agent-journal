<?php

declare(strict_types=1);

namespace Domain\Questions\Events;

use App\Engine\Bus\Data\EventOrigin;
use App\Engine\Options\Option;

/**
 * A question got its answer.
 */
final readonly class QuestionAnswered implements QuestionEvent
{
    /** @param Option<string> $inboxId */
    public function __construct(
        public string $questionId,
        public int $number,
        public Option $inboxId,
        public EventOrigin $origin,
    ) {}
}

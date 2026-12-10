<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use Domain\Questions\Enums\QuestionStatus;
use Spatie\LaravelData\Data;

/**
 * A question as it is sent out.
 */
final class QuestionResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $title,
        public readonly string $context,
        public readonly string $answer,
        public readonly QuestionStatus $status,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new question is made with.
 */
final class CreateQuestionData extends Data
{
    public function __construct(
        #[Max(60)]
        public readonly string $title,
        public readonly string $context,
    ) {}
}

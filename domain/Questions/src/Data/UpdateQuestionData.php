<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use Domain\Questions\Enums\QuestionStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a question: each part left out stays as it is.
 */
final class UpdateQuestionData extends Data
{
    public function __construct(
        #[Max(60)]
        public readonly string|Optional $title = new Optional(),
        public readonly string|Optional $context = new Optional(),
        public readonly string|Optional $answer = new Optional(),
        public readonly QuestionStatus|Optional $status = new Optional(),
    ) {}
}

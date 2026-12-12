<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * The answer the user gives to a question an agent asked in a chat.
 */
final class CreateChatQuestionAnswerData extends Data
{
    public function __construct(
        #[Max(20000)]
        public readonly string $answer,
    ) {}
}

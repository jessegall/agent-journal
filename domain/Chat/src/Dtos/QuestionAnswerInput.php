<?php

declare(strict_types=1);

namespace Domain\Chat\Dtos;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Size;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * An answer to a question card: the question's id and the answer, an option of a choice or any text.
 *
 * @deprecated
 */
final class QuestionAnswerInput extends Dto
{
    public function __construct(
        #[Ulid]
        #[Size(26)]
        public readonly string $questionId,
        #[Max(10000)]
        public readonly string $answer,
    ) {}
}

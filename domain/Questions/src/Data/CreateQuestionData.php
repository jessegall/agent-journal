<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new question is made with.
 */
final class CreateQuestionData extends JournalData
{
    public function __construct(
        #[Max(60)]
        public readonly string $title,
        public readonly string $context,
    ) {}
}

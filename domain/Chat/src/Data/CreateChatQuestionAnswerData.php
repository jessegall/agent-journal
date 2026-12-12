<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The answer the user gives to a question an agent asked in a chat.
 */
final class CreateChatQuestionAnswerData extends JournalData
{
    public function __construct(
        #[Max(20000)]
        public readonly string $answer,
    ) {}
}

<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * What a new chat is: its name, and the model and effort its agent runs on.
 */
final class CreateChatData extends JournalData
{
    public function __construct(
        #[Max(120)]
        public readonly string $label,
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
    ) {}
}

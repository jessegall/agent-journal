<?php

declare(strict_types=1);

namespace Domain\Questions\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An answer a question offers: its label, which is the answer once it is chosen, and what it means.
 */
#[TypeScript]
final class QuestionChoiceData extends JournalData
{
    /**
     * @param  string  $label
     * @param  Option<string>  $note
     */
    public function __construct(
        #[Trimmed]
        #[Max(200)]
        public readonly string $label,
        #[Max(500)]
        public readonly Option $note,
    ) {}
}

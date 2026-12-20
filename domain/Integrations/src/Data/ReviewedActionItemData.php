<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An action in the list of the review: one to tick, or one the journal cannot do and why.
 */
#[TypeScript]
final class ReviewedActionItemData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  string  $line
     * @param  Option<string>  $reason
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly string $line,
        public readonly Option $reason,
    ) {}
}

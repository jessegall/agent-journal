<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Proposed lines beside those in use, as one text with the numbers of the added and removed lines.
 */
#[TypeScript]
final class ProposedCodeData extends JournalData
{
    /**
     * @param  string  $code
     * @param  list<int>  $added  line numbers, from 1
     * @param  list<int>  $removed  line numbers, from 1
     */
    public function __construct(
        public readonly string $code,
        public readonly array $added,
        public readonly array $removed,
    ) {}
}

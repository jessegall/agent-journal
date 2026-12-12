<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A list's search: its field's label, the words searched for, what it says when nothing matches, its clear button,
 * the query value it sends and the address it visits, the list as it is without its search and its page.
 */
#[TypeScript]
final class ListSearchData extends JournalData
{
    public function __construct(
        public readonly string $label,
        public readonly string $words,
        public readonly string $noMatch,
        public readonly string $clearLabel,
        public readonly string $parameter,
        public readonly string $href,
    ) {}
}

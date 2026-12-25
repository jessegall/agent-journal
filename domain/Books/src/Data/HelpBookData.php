<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The help of the journal as the last book of the list.
 */
#[TypeScript]
final class HelpBookData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $href,
        public readonly int $pageCount,
    ) {}
}

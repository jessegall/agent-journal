<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A page on the card of a book in a chat, with what goes on with it.
 */
#[TypeScript]
final class BookCardPageData extends JournalData
{
    public function __construct(
        public readonly string $title,
        public readonly string $href,
        public readonly string $label,
    ) {}
}

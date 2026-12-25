<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the viewer of a book was, and how many of its pages have something new for them.
 */
#[TypeScript]
final class BookProgressData extends JournalData
{
    /**
     * @param  Option<string>  $lastReadHref  none for somebody who never opened a page of it
     * @param  int  $newCount
     * @param  Option<string>  $firstNewHref
     */
    public function __construct(
        public readonly Option $lastReadHref,
        public readonly int $newCount,
        public readonly Option $firstNewHref,
    ) {}
}

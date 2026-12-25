<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Who writes a book: the name, the mark of an agent, and whether a page of the book is being written now.
 */
#[TypeScript]
final class BookWriterData extends JournalData
{
    /**
     * @param  string  $name
     * @param  Option<DriverMarkData>  $mark  none for a user
     * @param  bool  $isWriting
     */
    public function __construct(
        public readonly string $name,
        public readonly Option $mark,
        public readonly bool $isWriting,
    ) {}
}

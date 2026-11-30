<?php

declare(strict_types=1);

namespace Domain\Documents\Http\View;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The documents or the reports the library's filters find, and where Show more goes on from when there are more.
 */
#[TypeScript]
final class LibraryList extends Data
{
    /**
     * @param  list<LibraryRow>  $rows
     */
    public function __construct(
        #[DataCollectionOf(LibraryRow::class)]
        public readonly array $rows,
        public readonly string|null $next,
        public readonly int $total,
    ) {}
}

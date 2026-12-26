<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chapter or a page that was deleted from a book, with who deleted it and when, and the way to put it back.
 */
#[TypeScript]
final class DeletedEntryData extends JournalData
{
    /**
     * @param  string  $id
     * @param  string  $title
     * @param  string  $detail  the chapter of a page, or the word for a chapter
     * @param  string  $name
     * @param  string  $time
     * @param  string  $putBackHref
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $title,
        public readonly string $detail,
        public readonly string $name,
        public readonly string $time,
        public readonly string $putBackHref,
    ) {}
}

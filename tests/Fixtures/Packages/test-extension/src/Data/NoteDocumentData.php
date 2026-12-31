<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\JournalData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document in the list beside which it opens.
 */
#[TypeScript]
final class NoteDocumentData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $href  where the document opens beside the list
     */
    public function __construct(
        public readonly string $title,
        public readonly string $href,
    ) {}
}

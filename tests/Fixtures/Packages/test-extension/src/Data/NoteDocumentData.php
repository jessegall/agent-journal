<?php

declare(strict_types=1);

namespace Domain\TestExtension\Data;

use App\Engine\Data\JournalData;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Documents\Contracts\DocumentContract;
use Domain\Documents\DocumentsDomain;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document in the list beside which it opens.
 */
#[TypeScript]
#[RequiresOptionalDomain(DocumentsDomain::class)]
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

    /**
     * The document as a line, with the address that opens it beside the list.
     */
    public static function fromDocumentContract(DocumentContract $document): self
    {
        return self::from([
            'title' => $document->title,
            'href' => route('test-notes.documents.show', $document->id),
        ]);
    }
}

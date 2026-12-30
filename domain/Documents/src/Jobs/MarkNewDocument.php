<?php

declare(strict_types=1);

namespace Domain\Documents\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\ChatDomain;
use Domain\Chat\Concerns\MarksRecord;
use Domain\Chat\Dto\RecordLine;
use Domain\Documents\Marks\CreatedDocumentMark;
use Domain\Documents\Mcp\Tools\CreateDocumentTool;
use Domain\Documents\Models\Document;
use Override;

/**
 * Writes in the chat of the run that a document was created, with the title of the document, which opens it.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkNewDocument implements Job
{
    use MarksRecord;

    /**
     * @param  string  $documentId
     * @param  Option<RunOrigin>  $origin  the run behind the request; none outside a run
     */
    public function __construct(public string $documentId, public Option $origin = new None()) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function line(): Option
    {
        return Document::findById($this->documentId)->map(self::lineOf(...));
    }

    /**
     * The line of the document, under its title.
     */
    private static function lineOf(Document $document): RecordLine
    {
        return self::lineAbout(
            RecordReference::of($document),
            $document->title,
            CreateDocumentTool::class,
            CreatedDocumentMark::KEY,
        );
    }
}

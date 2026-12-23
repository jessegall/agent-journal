<?php

declare(strict_types=1);

namespace Domain\Documents\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Documents\Dto\SavedDocument;
use Domain\Documents\Models\Document;
use Domain\Documents\Resources\DocumentResource;
use Override;

/**
 * A tool that writes in a document and answers with the revision it made.
 */
abstract class DocumentWritingTool extends CommandTool
{
    /**
     * The document that was saved, with the number of its newest revision.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof DocumentResource) {
            return parent::outputOf($result);
        }

        $document = Document::query()->findOrFail($result->id);

        return SavedDocument::fromDocument($document);
    }
}

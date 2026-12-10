<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Loaders;

use Domain\Documents\Contracts\Documents\DocumentSource;
use Domain\Documents\Data\DocumentPanelData;
use Domain\Documents\Data\DocumentPanelInput;

/**
 * Reads one document for a side panel, or for the split beside the chat, wherever it is opened.
 *
 * @deprecated
 */
final readonly class DocumentPanelLoader
{
    public function __construct(private DocumentSource $documents) {}

    public function __invoke(DocumentPanelInput $input): DocumentPanelData
    {
        return DocumentPanelData::fromDocumentView($this->documents->show($input->number()));
    }
}

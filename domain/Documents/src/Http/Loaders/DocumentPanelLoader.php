<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Loaders;

use App\Support\MarkdownText;
use Domain\Documents\Contracts\Documents\DocumentRepository;
use Domain\Documents\Data\DocumentPanelData;
use Domain\Documents\Data\DocumentPanelInput;

/**
 * Reads one document for a side panel, or for the split beside the chat, wherever it is opened.
 */
final readonly class DocumentPanelLoader
{
    public function __construct(private DocumentRepository $documents) {}

    public function __invoke(DocumentPanelInput $input): DocumentPanelData
    {
        $document = $this->documents->show($input->number());

        return DocumentPanelData::from([
            'number' => $document->number,
            'title' => $document->title,
            'revision' => $document->revision,
            'createdAt' => $document->createdAt,
            'bodyHtml' => MarkdownText::body($document->body)->toSafeHtml(),
        ]);
    }
}

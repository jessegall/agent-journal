<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Documents\Models\Document;

/**
 * A document as an item of its list, built from the model.
 */
final class DocumentListItemData extends ListPageItemData
{
    /**
     * A document as an item of the documents list, with its number, title and status.
     */
    public static function fromDocument(Document $document): ListPageItemData
    {
        $item = self::atRoute($document->id, $document->shownTitle(), Icon::Documents, 'documents.show');

        if ($document->isDraft()) {
            return $item->withLine(__('documents.list_item.from_document.draft_line'));
        }

        foreach ($document->abstract as $abstract) {
            $line = __('documents.list_item.from_document.line', [
                'number' => $document->number,
                'abstract' => $abstract,
            ]);

            return $item->withLine($line);
        }

        $numberLine = __('documents.list_item.from_document.line_without_abstract', ['number' => $document->number]);

        return $item->withLine($numberLine);
    }
}

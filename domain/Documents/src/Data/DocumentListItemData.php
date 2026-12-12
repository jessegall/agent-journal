<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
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
        $href = route('documents.show', $document->id);
        $line = "Doc {$document->number} · {$document->abstract}";

        return self::of($document->id, $document->title, Icon::Documents, $href)->withLine($line);
    }
}

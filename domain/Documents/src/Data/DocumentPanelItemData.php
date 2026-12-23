<?php

declare(strict_types=1);

namespace Domain\Documents\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Documents\Models\Document;
use Illuminate\Support\Carbon;

/**
 * A document as an item of the Documents tab beside a chat, built from the model.
 */
final class DocumentPanelItemData extends PanelItemData
{
    /**
     * The document with its number, and when it last changed and what it is about below its title.
     */
    public static function fromDocument(Document $document): PanelItemData
    {
        $changedAt = $document->updated_at ?? Carbon::now();
        $parts = [$changedAt->ago(), ...$document->abstract];

        return self::atRoute($document->id, $document->title, Icon::Documents, 'documents.show')
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($document)))
            ->withLine(implode(' · ', array_filter($parts)))
            ->withNumber($document->number)
            ->sayingAgeOf($changedAt);
    }
}

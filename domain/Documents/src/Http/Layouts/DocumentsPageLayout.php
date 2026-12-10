<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Http\Data\ListPageItemData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
use Domain\Documents\DocumentsStore;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;

/**
 * Every document, newest number first: the list every document page shows.
 *
 * @extends ListPageLayout<Document>
 */
abstract class DocumentsPageLayout extends ListPageLayout
{
    #[Hidden, FromContainer(DocumentsStore::class)]
    public DocumentsStore $documents;

    /**
     * The page's Inertia component.
     */
    final public function component(): string
    {
        return 'documents/Index';
    }

    /**
     * The heading of the documents page.
     */
    final protected function title(): string
    {
        return 'Documents';
    }

    final protected function query(): Builder
    {
        return $this->documents->listQuery();
    }

    /**
     * Makes the list item for a document.
     *
     * @param  Document  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('documents.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Documents);
    }

    /**
     * The notice shown while there are no documents.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Documents, 'No documents yet', 'A document holds a design, a spec or any knowledge worth keeping.');
    }

    final protected function listHref(): string
    {
        return route('documents.index');
    }
}

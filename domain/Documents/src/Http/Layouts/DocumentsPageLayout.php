<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\PageNoticeData;
use App\Engine\Pages\Enums\Icon;
use App\Engine\Pages\ListPageLayout;
use Domain\Documents\DocumentsDomain;
use Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every document, newest number first: the list every document page shows.
 *
 * @extends ListPageLayout<Document>
 */
abstract class DocumentsPageLayout extends ListPageLayout
{
    public function __construct(protected readonly DocumentsDomain $documents) {}

    final protected function component(): string
    {
        return 'documents/Index';
    }

    final protected function title(): string
    {
        return 'Documents';
    }

    final protected function query(): Builder
    {
        return $this->documents->listQuery();
    }

    /**
     * @param  Document  $record
     */
    final protected function itemOf(Model $record): ListPageItemData
    {
        $href = route('documents.show', $record->id);
        $label = "#{$record->number} {$record->title}";

        return new ListPageItemData($record->id, $label, $record->status->value, $href, Icon::Documents);
    }

    final protected function emptyNotice(): PageNoticeData
    {
        return new PageNoticeData(Icon::Documents, 'No documents yet', 'A document holds a design, a spec or any knowledge worth keeping.');
    }

    final protected function listHref(): string
    {
        return route('documents.index');
    }
}

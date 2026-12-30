<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Documents\Commands\DraftDocument\DraftDocumentCommand;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Models\Document;
use Override;

/**
 * Every document, newest number first: the list every document page shows.
 *
 * @extends ListPageLayout<Document>
 */
abstract class DocumentsPageLayout extends ListPageLayout
{
    #[Override]
    final public function title(): string
    {
        return __('documents.title');
    }

    #[Override]
    final protected function query(): ListSource
    {
        return new ListQuery(
            Document::reachableQuery()->forType(DocumentType::Document)->withoutBody()->written()->newestNumberFirst(),
        );
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::of(
            Icon::Documents,
            __('documents.empty_notice.title'),
            __('documents.empty_notice.text'),
        );
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::post(
            __('documents.actions.label'),
            ReaderActionAddress::withoutRecord(DraftDocumentCommand::class, ReaderActionAddress::QUIET),
        );

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function listHref(): string
    {
        return route('documents.index');
    }

    #[Override]
    final protected function wayLine(): string
    {
        return __('documents.landing.way_line');
    }

    #[Override]
    final protected function countWords(int $count): string
    {
        return trans_choice('documents.landing.count', $count);
    }
}

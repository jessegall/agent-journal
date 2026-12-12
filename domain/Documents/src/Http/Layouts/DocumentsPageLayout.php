<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
use Domain\Documents\Models\Document;

/**
 * Every document, newest number first: the list every document page shows.
 *
 * @extends ListPageLayout<Document>
 */
abstract class DocumentsPageLayout extends ListPageLayout
{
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

    final protected function query(): ListQuery
    {
        return new ListQuery(Document::query()->newestNumberFirst());
    }

    /**
     * The notice shown while there are no documents.
     */
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Documents,
            'title' => 'No documents yet',
            'text' => 'A document holds a design, a spec or any knowledge worth keeping.',
        ]);
    }

    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog('New document', 'documents.create');

        return PageActionSetData::withPrimary($primary);
    }

    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', 'Title', 'What the document is about'),
            CreationFieldData::text('abstract', 'Abstract', 'One line on what it holds'),
            CreationFieldData::multiline('body', 'Document', 'The document itself'),
        ];

        $address = ReaderActionAddress::withoutRecord(CreateDocumentCommand::class);
        $form = CreationFormData::of('documents.create', 'New document', $fields, 'Create document', $address);

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('documents.index');
    }
}

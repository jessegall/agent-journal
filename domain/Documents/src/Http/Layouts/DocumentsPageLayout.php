<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Engine\Domains\ListQuery;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Enums\CreationFieldType;
use App\Http\Enums\Icon;
use App\Http\Layouts\ListPageLayout;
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
            CreationFieldData::from([
                'name' => 'title',
                'label' => 'Title',
                'type' => CreationFieldType::Text,
                'placeholder' => 'What the document is about',
            ]),
            CreationFieldData::from([
                'name' => 'abstract',
                'label' => 'Abstract',
                'type' => CreationFieldType::Text,
                'placeholder' => 'One line on what it holds',
            ]),
            CreationFieldData::from([
                'name' => 'body',
                'label' => 'Document',
                'type' => CreationFieldType::Multiline,
                'placeholder' => 'The document itself',
            ]),
        ];

        $form = CreationFormData::of('documents.create', 'New document', $fields, 'Create document', route('documents.store'));

        return [
            $form,
        ];
    }

    final protected function listHref(): string
    {
        return route('documents.index');
    }
}

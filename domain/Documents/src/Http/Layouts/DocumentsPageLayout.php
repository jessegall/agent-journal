<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\ListQuery;
use App\Enums\Icon;
use App\Http\Data\CreationFieldData;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\ListPageLayout;
use Domain\Documents\Commands\CreateDocument\CreateDocumentCommand;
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
        return new ListQuery(Document::query()->newestNumberFirst());
    }

    #[Override]
    final protected function emptyNotice(): PageNoticeData
    {
        return PageNoticeData::from([
            'icon' => Icon::Documents,
            'title' => __('documents.empty_notice.title'),
            'text' => __('documents.empty_notice.text'),
        ]);
    }

    #[Override]
    final protected function actions(): PageActionSetData
    {
        $primary = PageActionData::dialog(__('documents.actions.label'), DialogReferenceData::to(CreateDocumentCommand::class));

        return PageActionSetData::withPrimary($primary);
    }

    #[Override]
    final protected function creationForms(): array
    {
        $fields = [
            CreationFieldData::text('title', __('documents.creation_forms.label.title'), __('documents.creation_forms.placeholder.what_the_document')),
            CreationFieldData::text('abstract', __('documents.creation_forms.label.abstract'), __('documents.creation_forms.placeholder.one_line_on')),
            CreationFieldData::markdown('body', __('documents.creation_forms.label.document'), __('documents.creation_forms.placeholder.the_document_itself')),
        ];

        $title = __('documents.creation_forms.title');
        $submit = __('documents.creation_forms.submit');

        return [CreationFormData::forCommand(CreateDocumentCommand::class, $title, $fields, $submit)];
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
}

<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use Domain\Documents\Http\Pages\Documents\DocumentsPage;
use Domain\Documents\Http\Pages\Revision\RevisionPage;
use Domain\Documents\Http\Requests\RecordPageRequest;

/**
 * The Documents page, rendered from its page object.
 */
final readonly class DocumentsController
{
    public const string PAGE = DocumentsPage::COMPONENT;

    public const string REVISION_PAGE = RevisionPage::COMPONENT;

    public function index(): DocumentsPage
    {
        return DocumentsPage::from();
    }

    public function document(RecordPageRequest $request): DocumentsPage
    {
        return DocumentsPage::from();
    }

    public function report(RecordPageRequest $request): DocumentsPage
    {
        return DocumentsPage::from();
    }

    public function revision(): RevisionPage
    {
        return RevisionPage::from();
    }
}

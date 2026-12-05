<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
use Domain\Documents\Http\Pages\Documents\DocumentDetailsPage;
use Domain\Documents\Http\Pages\Documents\DocumentHistoryPage;
use Domain\Documents\Http\Pages\Documents\DocumentLinksPage;
use Domain\Documents\Http\Pages\Documents\DocumentsIndexPage;
use Domain\Documents\Http\Pages\Documents\DocumentTextPage;
use Domain\Documents\Http\Pages\Documents\ReportDetailsPage;
use Domain\Documents\Http\Pages\Documents\ReportLinksPage;
use Domain\Documents\Http\Pages\Documents\ReportTextPage;
use Domain\Documents\Http\Pages\Revision\RevisionPage;

/**
 * The Documents page, rendered from its page object.
 */
final readonly class DocumentsController
{
    public const string PAGE = DocumentsPageLayout::COMPONENT;

    public const string REVISION_PAGE = RevisionPage::COMPONENT;

    public function index(): DocumentsIndexPage
    {
        return DocumentsIndexPage::from();
    }

    public function document(): DocumentTextPage
    {
        return DocumentTextPage::from();
    }

    public function documentHistory(): DocumentHistoryPage
    {
        return DocumentHistoryPage::from();
    }

    public function documentLinks(): DocumentLinksPage
    {
        return DocumentLinksPage::from();
    }

    public function documentDetails(): DocumentDetailsPage
    {
        return DocumentDetailsPage::from();
    }

    public function report(): ReportTextPage
    {
        return ReportTextPage::from();
    }

    public function reportLinks(): ReportLinksPage
    {
        return ReportLinksPage::from();
    }

    public function reportDetails(): ReportDetailsPage
    {
        return ReportDetailsPage::from();
    }

    public function revision(): RevisionPage
    {
        return RevisionPage::from();
    }
}

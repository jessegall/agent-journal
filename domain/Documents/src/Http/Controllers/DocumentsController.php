<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use App\Http\Controllers\JournalController;
use Domain\Documents\Http\Pages\Documents\DocumentDetailsPage;
use Domain\Documents\Http\Pages\Documents\DocumentHistoryPage;
use Domain\Documents\Http\Pages\Documents\DocumentLinksPage;
use Domain\Documents\Http\Pages\Documents\DocumentsIndexPage;
use Domain\Documents\Http\Pages\Documents\DocumentTextPage;
use Domain\Documents\Http\Pages\Documents\ReportDetailsPage;
use Domain\Documents\Http\Pages\Documents\ReportLinksPage;
use Domain\Documents\Http\Pages\Documents\ReportTextPage;
use Domain\Documents\Http\Pages\Revision\RevisionPage;
use Inertia\Response;

/**
 * The Documents page, rendered from its page object.
 *
 * @deprecated
 */
final readonly class DocumentsController extends JournalController
{
    public function index(): Response
    {
        return $this->renderPage(DocumentsIndexPage::class);
    }

    public function document(): Response
    {
        return $this->renderPage(DocumentTextPage::class);
    }

    public function documentHistory(): Response
    {
        return $this->renderPage(DocumentHistoryPage::class);
    }

    public function documentLinks(): Response
    {
        return $this->renderPage(DocumentLinksPage::class);
    }

    public function documentDetails(): Response
    {
        return $this->renderPage(DocumentDetailsPage::class);
    }

    public function report(): Response
    {
        return $this->renderPage(ReportTextPage::class);
    }

    public function reportLinks(): Response
    {
        return $this->renderPage(ReportLinksPage::class);
    }

    public function reportDetails(): Response
    {
        return $this->renderPage(ReportDetailsPage::class);
    }

    public function revision(): Response
    {
        return $this->renderPage(RevisionPage::class);
    }
}

<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\Pages\Documents\DocumentsPage;
use Domain\Documents\Http\Pages\Revision\RevisionPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Documents page, rendered from its page object.
 */
final readonly class DocumentsController
{
    public const string PAGE = 'documents/Index';

    public const string REVISION_PAGE = 'documents/Revision';

    public function __construct(private ResponseFactory $inertia) {}

    public function index(): Response
    {
        return $this->inertia->render(self::PAGE, DocumentsPage::from());
    }

    public function document(RecordPageRequest $request): Response
    {
        return $this->inertia->render(self::PAGE, DocumentsPage::from());
    }

    public function report(RecordPageRequest $request): Response
    {
        return $this->inertia->render(self::PAGE, DocumentsPage::from());
    }

    public function revision(): Response
    {
        $page = RevisionPage::from();

        return $this->inertia->render(self::REVISION_PAGE, $page)->with('title', $page->title());
    }
}

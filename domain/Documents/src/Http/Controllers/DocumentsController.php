<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Controllers;

use Domain\Documents\Http\View\DocumentsPage;
use Inertia\Response;
use Inertia\ResponseFactory;

/**
 * The Documents page, rendered from its page object.
 */
final readonly class DocumentsController
{
    public const string PAGE = 'documents/Index';

    public function __construct(private ResponseFactory $inertia) {}

    public function __invoke(): Response
    {
        return $this->inertia->render(self::PAGE, DocumentsPage::from());
    }
}

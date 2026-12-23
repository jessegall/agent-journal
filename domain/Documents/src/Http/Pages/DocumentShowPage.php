<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\Route;
use Domain\Documents\Http\Layouts\DocumentEditorPageLayout;
use Domain\Documents\Http\Requests\DocumentShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One document on its full page. Opening it changes nothing.
 */
#[TypeScript]
#[Route('/documents/{document}', 'documents.show')]
#[PageRequest(DocumentShowRequest::class)]
final class DocumentShowPage extends DocumentEditorPageLayout {}

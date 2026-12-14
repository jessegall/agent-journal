<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Screens\Attributes\Route;
use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of documents alone.
 */
#[TypeScript]
#[Route('/documents', 'documents.index')]
final class DocumentsIndexPage extends DocumentsPageLayout {}

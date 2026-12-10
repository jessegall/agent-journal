<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use Domain\Documents\Http\Layouts\DocumentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of documents alone.
 */
#[TypeScript]
final class DocumentsIndexPage extends DocumentsPageLayout {}

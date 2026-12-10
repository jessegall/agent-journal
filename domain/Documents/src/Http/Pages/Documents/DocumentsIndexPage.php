<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents;

use Domain\Documents\Http\Layouts\Documents\DocumentsPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The library with nothing open beside it.
 *
 * @deprecated
 */
#[TypeScript]
final class DocumentsIndexPage extends DocumentsPageLayout {}

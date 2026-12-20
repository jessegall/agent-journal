<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Documents\Http\Pages\DocumentShowPage;

/**
 * A document with one panel open beside it. Each panel is a child page of its own, which any domain may add.
 */
#[ParentPage(DocumentShowPage::class)]
abstract class DocumentPanelPageLayout extends DocumentEditorPageLayout {}

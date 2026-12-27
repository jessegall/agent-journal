<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Enums\Icon;
use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Documents\Http\Layouts\DocumentPanelPageLayout;
use Domain\Documents\Http\Requests\DocumentHistoryRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The versions of a document beside its newest text.
 */
#[TypeScript]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[ChildScreen('history', 'documents.history', 'core.editor.history', Icon::Clock, 10)]
#[PageRequest(DocumentHistoryRequest::class)]
final class DocumentHistoryPage extends DocumentPanelPageLayout
{
    use ListsTextVersions;
}

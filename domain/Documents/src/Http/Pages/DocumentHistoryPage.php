<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Enums\Icon;
use App\Http\Layouts\Concerns\HasTextVersions;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Documents\Http\Layouts\DocumentPanelPageLayout;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The versions of a document beside its newest text.
 */
#[TypeScript]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[ChildScreen('history', 'documents.history', 'core.editor.history', Icon::Clock, 10)]
final class DocumentHistoryPage extends DocumentPanelPageLayout
{
    use HasTextVersions;
}

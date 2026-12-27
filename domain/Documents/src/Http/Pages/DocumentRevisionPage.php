<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Http\Layouts\Concerns\ListsTextVersions;
use App\Http\Layouts\Concerns\ShowsTextVersion;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Documents\Http\Layouts\DocumentPanelPageLayout;
use Domain\Documents\Http\Requests\DocumentRevisionRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An earlier version of a document, read in the place of its newest text, with the history beside it.
 */
#[TypeScript]
#[SharedTab(DocumentHistoryPage::class)]
#[ChildAddress('revisions/{revision}', 'documents.revision')]
#[PanelComponent('components/editor/VersionList', EditorPageLayout::class)]
#[PageRequest(DocumentRevisionRequest::class)]
final class DocumentRevisionPage extends DocumentPanelPageLayout
{
    use ListsTextVersions;
    use ShowsTextVersion;
}

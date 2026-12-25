<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages;

use App\Engine\Records\Events\RecordShareEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Documents\Events\DocumentEvent;
use Domain\Documents\Http\Layouts\DocumentPanelPageLayout;
use Domain\Documents\Http\Requests\DocumentDetailsRequest;
use Domain\Documents\Http\Resolvers\DocumentDetailsResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of a document beside its text.
 */
#[TypeScript]
#[PageRequest(DocumentDetailsRequest::class)]
#[PanelComponent('components/editor/EditorDetails', EditorPageLayout::class)]
#[ChildScreen('details', 'documents.details', 'core.editor.details', Icon::Settings, 30)]
final class DocumentDetailsPage extends DocumentPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataCollectionOf(EditorDetailData::class)]
    #[DataResolver(DocumentDetailsResolver::class, reloadSignals: [DocumentEvent::class, RecordShareEvent::class])]
    public LiveProp|array $details;
}

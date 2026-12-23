<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Instructions\Events\UserInstructionEvent;
use Domain\Instructions\Http\Layouts\InstructionPanelPageLayout;
use Domain\Instructions\Http\Requests\InstructionDetailsRequest;
use Domain\Instructions\Http\Resolvers\InstructionDetailsResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of an instruction beside its text.
 */
#[TypeScript]
#[PanelComponent('components/editor/EditorDetails', EditorPageLayout::class)]
#[ChildScreen('details', 'instructions.details', 'core.editor.details', Icon::Settings, 30)]
#[PageRequest(InstructionDetailsRequest::class)]
final class InstructionDetailsPage extends InstructionPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataCollectionOf(EditorDetailData::class)]
    #[DataResolver(InstructionDetailsResolver::class, reloadSignals: [UserInstructionEvent::class])]
    public LiveProp|array $details;
}

<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Pages;

use App\Engine\Settings\Events\SettingEvent;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Instructions\Http\Layouts\ShippedInstructionPanelPageLayout;
use Domain\Instructions\Http\Requests\InstructionBuiltInDetailsRequest;
use Domain\Instructions\Http\Resolvers\ShippedInstructionDetailsResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of an instruction beside its text.
 */
#[TypeScript]
#[PanelComponent('components/editor/EditorDetails', EditorPageLayout::class)]
#[ChildScreen('details', 'instructions.built-in.details', 'core.editor.details', Icon::Settings, 30)]
#[PageRequest(InstructionBuiltInDetailsRequest::class)]
final class ShippedInstructionDetailsPage extends ShippedInstructionPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataCollectionOf(EditorDetailData::class)]
    #[DataResolver(ShippedInstructionDetailsResolver::class, reloadSignals: [SettingEvent::class])]
    public LiveProp|array $details;
}

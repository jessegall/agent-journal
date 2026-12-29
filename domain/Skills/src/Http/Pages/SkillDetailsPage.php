<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Data\ShippedPartData;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Skills\Events\SkillEvent;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillDetailsRequest;
use Domain\Skills\Http\Resolvers\SkillDetailsResolver;
use Domain\Skills\Http\Resolvers\SkillOriginalsResolver;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of a skill beside its text.
 */
#[TypeScript]
#[PanelComponent('components/editor/EditorDetails', EditorPageLayout::class)]
#[ChildScreen('details', 'skills.details', 'core.editor.details', Icon::Settings, 30)]
#[PageRequest(SkillDetailsRequest::class)]
final class SkillDetailsPage extends SkillPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataCollectionOf(EditorDetailData::class)]
    #[DataResolver(SkillDetailsResolver::class, reloadSignals: [SkillEvent::class])]
    public LiveProp|array $details;

    /**
     * The changed parts of a shipped skill beside the original, read when a user asks to see it.
     *
     * @var OptionalProp|list<ShippedPartData>
     */
    #[DataCollectionOf(ShippedPartData::class)]
    #[DataResolver(SkillOriginalsResolver::class)]
    public OptionalProp|array $originals;
}

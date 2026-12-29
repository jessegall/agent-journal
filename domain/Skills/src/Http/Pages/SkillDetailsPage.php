<?php

declare(strict_types=1);

namespace Domain\Skills\Http\Pages;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\EditorDetailData;
use App\Http\Layouts\EditorPageLayout;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use Domain\Skills\Http\Layouts\SkillPanelPageLayout;
use Domain\Skills\Http\Requests\SkillDetailsRequest;
use Domain\Skills\Http\Resolvers\SkillDetailsReader;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The summary, the status and the facts of a skill beside its text.
 */
#[TypeScript]
#[PageRequest(SkillDetailsRequest::class)]
#[PanelComponent('components/editor/EditorDetails', EditorPageLayout::class)]
#[ChildScreen('details', 'skills.details', 'core.editor.details', Icon::Settings, 30)]
final class SkillDetailsPage extends SkillPanelPageLayout
{
    /**
     * @var LiveProp|list<EditorDetailData>
     */
    #[DataResolver(SkillDetailsReader::class)]
    #[DataCollectionOf(EditorDetailData::class)]
    public LiveProp|array $details;
}
